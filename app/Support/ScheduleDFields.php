<?php
namespace App\Support;

use Illuminate\Support\Facades\Validator;

/**
 * Dividend record validation rules for the demonstration schema.
 */
final class ScheduleDFields
{
    public const HEADERS = ['reference', 'recipient_tin', 'recipient_name', 'payment_date', 'gross_amount', 'withheld_amount', 'currency'];
    public const MAX_ROWS = 5000;
    public const CHUNK_SIZE = 1000;
    public const MAX_ERRORS = 40;

    public static function normalize(array $input): array
    {
        $data = [];
        foreach (self::HEADERS as $key) {
            $value = $input[$key] ?? null;
            $data[$key] = is_string($value) ? trim($value) : $value;
        }
        foreach (['reference', 'currency'] as $key) {
            if (is_string($data[$key])) {
                $data[$key] = strtoupper($data[$key]);
            }
        }
        return $data;
    }

    public static function rules(): array
    {
        return [
            'reference' => ['bail', 'required', 'string', 'regex:/^[A-Z0-9][A-Z0-9._-]{0,39}$/D'],
            'recipient_tin' => ['bail', 'required', 'string', 'regex:/^[0-9]{5,20}$/D'],
            'recipient_name' => ['bail', 'required', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/', 'not_regex:/^[=+@-]/'],
            'payment_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:2100-12-31'],
            'gross_amount' => ['bail', 'required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/D'],
            'withheld_amount' => ['bail', 'required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/D'],
            'currency' => ['bail', 'required', 'string', 'in:ETB,USD'],
        ];
    }

    public static function validate(array $input): array
    {
        $validator = Validator::make(self::normalize($input), self::rules());
        $validator->after(function ($validator) {
            if ($validator->errors()->has('gross_amount') || $validator->errors()->has('withheld_amount')) {
                return;
            }
            $data = $validator->getData();
            $gross = self::minor($data['gross_amount']);
            $withheld = self::minor($data['withheld_amount']);
            if ($gross <= 0) {
                $validator->errors()->add('gross_amount', 'Gross dividend must be greater than zero.');
            }
            if ($withheld > $gross) {
                $validator->errors()->add('withheld_amount', 'Withheld amount cannot exceed the gross dividend.');
            }
        });
        return $validator->validate();
    }

    public static function toStorage(array $validated): array
    {
        return [
            'reference' => $validated['reference'],
            'recipient_tin' => $validated['recipient_tin'],
            'recipient_name' => $validated['recipient_name'],
            'payment_date' => $validated['payment_date'],
            'gross_minor' => self::minor($validated['gross_amount']),
            'withheld_minor' => self::minor($validated['withheld_amount']),
            'currency' => $validated['currency'],
        ];
    }

    public static function minor(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    public static function formatMinor(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
