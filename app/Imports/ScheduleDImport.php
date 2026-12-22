<?php
namespace App\Imports;

use App\Models\ScheduleD;
use App\Support\ScheduleDFields as Fields;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use ZipArchive;

/**
 * Uses PhpSpreadsheet (the parser included with Laravel Excel) for exact header
 * checks, formula rejection and deterministic all-or-nothing imports.
 */
class ScheduleDImport
{
    private array $errors = [];
    private array $rows = [];
    private array $seen = [];
    private array $headerMap = [];

    public function import(string $path, string $extension, int $customerId, int $userId): int
    {
        $this->errors = $this->rows = $this->seen = $this->headerMap = [];
        if ($extension === 'csv') {
            $this->readCsv($path);
        } else {
            try {
                $this->readWorkbook($path, $extension);
            } catch (\PhpOffice\PhpSpreadsheet\Exception | \ErrorException | \ValueError $e) {
                $this->fail('The spreadsheet could not be read. Check its format and try again.');
            }
        }

        if (!$this->headerMap) {
            $this->fail('A header row is required.');
        }
        if (!$this->rows && !$this->errors) {
            $this->fail('The spreadsheet contains no data rows.');
        }
        if ($this->errors) {
            throw ValidationException::withMessages(['file' => $this->errors]);
        }

        // Ignore soft-delete state: an archived reference cannot be silently reused.
        foreach (array_chunk(array_map('strval', array_keys($this->seen)), 200) as $references) {
            $existing = ScheduleD::withTrashed()->forCustomer($customerId)
                ->whereIn('reference', $references)->pluck('reference');
            foreach ($existing as $reference) {
                $this->recordError($this->seen[$reference], 'reference already exists for this customer (including archived records).');
            }
        }
        if ($this->errors) {
            throw ValidationException::withMessages(['file' => $this->errors]);
        }

        try {
            DB::transaction(function () use ($customerId, $userId) {
                $now = now();
                foreach (array_chunk($this->rows, 50) as $batch) {
                    $records = array_map(fn ($row) => $row + [
                        'customer_id' => $customerId, 'created_by' => $userId,
                        'created_at' => $now, 'updated_at' => $now,
                    ], $batch);
                    ScheduleD::insert($records);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->fail('A reference was created by another request. No rows were imported; refresh and retry.');
        }
        return count($this->rows);
    }

    private function readCsv(string $path): void
    {
        $handle = fopen($path, 'rb');
        if (!$handle) {
            $this->fail('The CSV file could not be opened.');
        }
        try {
            $rowNumber = 0;
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (++$rowNumber > Fields::MAX_ROWS + 1) {
                    $this->fail('The file exceeds the 5,000 data-row limit.');
                }
                foreach ($row as $cell) {
                    if (is_string($cell) && (!mb_check_encoding($cell, 'UTF-8') || str_contains($cell, "\0"))) {
                        $this->fail('CSV must contain valid UTF-8 text.');
                    }
                }
                $this->consume($row, $rowNumber);
            }
        } finally {
            fclose($handle);
        }
    }

    private function readWorkbook(string $path, string $extension): void
    {
        $expected = ['xlsx' => 'Xlsx', 'xls' => 'Xls', 'ods' => 'Ods'][$extension] ?? null;
        if (!$expected) {
            $this->fail('Unsupported spreadsheet type.');
        }
        if (in_array($extension, ['xlsx', 'ods'], true)) {
            $this->checkZip($path);
        }
        $reader = IOFactory::createReader($expected);
        if (!$reader->canRead($path)) {
            $this->fail('The workbook content does not match the selected file type.');
        }
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($path);
        if (count($info) !== 1) {
            $this->fail('Use a workbook with exactly one worksheet.');
        }
        $sheetInfo = $info[0];
        $rowCount = (int) $sheetInfo['totalRows'];
        $columnCount = (int) $sheetInfo['totalColumns'];
        if ($rowCount > Fields::MAX_ROWS + 1 || $columnCount !== count(Fields::HEADERS)) {
            $this->fail('Use exactly seven columns and no more than 5,000 data rows.');
        }
        if ($rowCount < 1) {
            $this->fail('A header row is required.');
        }
        $reader->setLoadSheetsOnly($sheetInfo['worksheetName']);

        // Re-read bounded windows; do not evaluate spreadsheet formulas.
        for ($start = 1; $start <= $rowCount; $start += Fields::CHUNK_SIZE) {
            $end = min($rowCount, $start + Fields::CHUNK_SIZE - 1);
            $reader->setReadFilter(new class($start, $end) implements IReadFilter {
                public function __construct(private int $start, private int $end) {}
                public function readCell($columnAddress, $row, $worksheetName = ''): bool
                {
                    return $row >= $this->start && $row <= $this->end
                        && Coordinate::columnIndexFromString($columnAddress) <= count(Fields::HEADERS);
                }
            });
            $book = $reader->load($path);
            try {
                $sheet = $book->getSheet(0);
                for ($rowNumber = $start; $rowNumber <= $end; ++$rowNumber) {
                    $row = [];
                    $formula = false;
                    for ($col = 1; $col <= count(Fields::HEADERS); ++$col) {
                        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($col).$rowNumber);
                        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                            $formula = true;
                        }
                        $row[] = $cell->getValue();
                    }
                    if ($formula) {
                        if ($rowNumber === 1) $this->fail('Header cells cannot contain formulas.');
                        $this->recordError($rowNumber, 'formulas are not permitted. Enter literal values.');
                        continue;
                    }
                    $this->consume($row, $rowNumber);
                }
            } finally {
                $book->disconnectWorksheets();
            }
        }
    }

    private function checkZip(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            $this->fail('The workbook is not a valid compressed spreadsheet.');
        }
        try {
            if ($zip->numFiles > 1000) {
                $this->fail('The workbook contains too many embedded files.');
            }
            $bytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if ($entry === false || ($bytes += $entry['size']) > 100 * 1024 * 1024) {
                    $this->fail('The expanded workbook exceeds the allowed size.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function consume(array $row, int $number): void
    {
        if ($number === 1) {
            $headers = array_map(function ($value) {
                if (!is_string($value)) return '';
                return strtolower(preg_replace('/[ -]+/', '_', trim(preg_replace('/^\xEF\xBB\xBF/', '', $value))));
            }, $row);
            if (count($headers) !== count(Fields::HEADERS) || count(array_unique($headers)) !== count($headers)
                || array_diff(Fields::HEADERS, $headers) || array_diff($headers, Fields::HEADERS)) {
                $this->fail('Invalid headers. Download the template; all seven unique columns are required.');
            }
            $this->headerMap = array_flip($headers);
            return;
        }

        if (count(array_filter($row, fn ($v) => $v !== null && (!is_string($v) || trim($v) !== ''))) === 0) {
            return;
        }
        if (count($row) !== count(Fields::HEADERS)) {
            $this->recordError($number, 'each nonblank row must have exactly seven columns.');
            return;
        }
        $input = [];
        foreach ($this->headerMap as $key => $i) {
            $value = $row[$i];
            // Numeric spreadsheet amounts are accepted if their literal form has <=2 decimals.
            if (in_array($key, ['gross_amount', 'withheld_amount'], true) && (is_int($value) || is_float($value))) {
                $value = (string) $value;
            }
            // IDs and dates must be text to preserve leading zeros and avoid calendar ambiguity.
            if (!is_string($value) || preg_match('/^[\x00-\x20]*[=+@-]/', $value)) {
                $this->recordError($number, 'use literal text for identifiers/dates and nonnegative decimal amounts; formula-like values are not allowed.');
                return;
            }
            $input[$key] = $value;
        }
        try {
            $valid = Fields::validate($input);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->recordError($number, $field.': '.implode(' ', $messages));
            }
            return;
        }
        $reference = $valid['reference'];
        if (isset($this->seen[$reference])) {
            $this->recordError($number, 'duplicate reference in the uploaded file (first seen at row '.$this->seen[$reference].').');
            return;
        }
        $this->seen[$reference] = $number;
        $this->rows[] = Fields::toStorage($valid);
    }

    private function recordError(int $row, string $message): void
    {
        $this->errors[] = 'Row '.$row.': '.$message;
        if (count($this->errors) >= Fields::MAX_ERRORS) {
            $this->errors[] = 'Additional rows were not validated. Fix these errors and upload again.';
            throw ValidationException::withMessages(['file' => $this->errors]);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
