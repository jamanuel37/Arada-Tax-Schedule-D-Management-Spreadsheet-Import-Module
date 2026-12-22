<?php
namespace App\Http\Controllers;

use App\Imports\ScheduleDImport;
use App\Models\ScheduleD;
use App\Support\ScheduleDFields as Fields;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScheduleDController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:schedule-d.manage')->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    public function index(Request $request)
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $query = ScheduleD::forCustomer($this->customerId($request));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('recipient_tin', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }
        $records = $query->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString();
        return view('scheduleD.index', compact('records', 'search'));
    }

    public function create()
    {
        return view('scheduleD.create', ['record' => new ScheduleD()]);
    }

    public function store(Request $request)
    {
        $validated = Fields::validate($request->all());
        $this->checkReference($request, $validated['reference']);
        $record = new ScheduleD(Fields::toStorage($validated));
        $record->customer_id = $this->customerId($request);
        $record->created_by = $request->user()->id;
        $this->save($record);
        return redirect()->route('schedule-d.show', $record)->with('success', 'Dividend record created.');
    }

    public function show(Request $request, string $scheduleD)
    {
        return view('scheduleD.show', ['record' => $this->find($request, $scheduleD)]);
    }

    public function edit(Request $request, string $scheduleD)
    {
        return view('scheduleD.edit', ['record' => $this->find($request, $scheduleD)]);
    }

    public function update(Request $request, string $scheduleD)
    {
        $record = $this->find($request, $scheduleD);
        $validated = Fields::validate($request->all());
        $this->checkReference($request, $validated['reference'], $record->id);
        $record->fill(Fields::toStorage($validated));
        $this->save($record);
        return redirect()->route('schedule-d.show', $record)->with('success', 'Dividend record updated.');
    }

    public function destroy(Request $request, string $scheduleD)
    {
        $this->find($request, $scheduleD)->delete();
        return redirect()->route('schedule-d.index')->with('success', 'Dividend record archived.');
    }

    public function template()
    {
        return response()->download(base_path('samples/schedule-d-template.csv'), 'schedule-d-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importScheduleD(Request $request, ScheduleDImport $import)
    {
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls,csv,ods,txt', 'extensions:xlsx,xls,csv,ods']]);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $disk = Storage::disk('schedule-d-imports');
        $name = Str::uuid().'.'.$extension;
        try {
            $stored = $disk->putFileAs('', $file, $name, ['visibility' => 'private']);
            if (!$stored) {
                throw ValidationException::withMessages(['file' => 'Unable to store the temporary upload.']);
            }
            $count = $import->import($disk->path($stored), $extension, $this->customerId($request), $request->user()->id);
        } finally {
            $disk->delete($name);
        }
        return redirect()->route('schedule-d.index')->with('success', "{$count} dividend record(s) imported.");
    }

    private function customerId(Request $request): int
    {
        return (int) $request->user()->customer_id;
    }

    private function find(Request $request, string $id): ScheduleD
    {
        abort_unless(ctype_digit($id), 404);
        return ScheduleD::forCustomer($this->customerId($request))->findOrFail($id);
    }

    private function checkReference(Request $request, string $reference, ?int $except = null): void
    {
        $query = ScheduleD::withTrashed()->forCustomer($this->customerId($request))->where('reference', $reference);
        if ($except !== null) $query->where('id', '<>', $except);
        if ($query->exists()) {
            throw ValidationException::withMessages(['reference' => 'This reference already exists for your customer, including archived records.']);
        }
    }

    private function save(ScheduleD $record): void
    {
        try {
            $record->save();
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['reference' => 'This reference already exists. Refresh and retry.']);
        }
    }
}
