@extends('scheduleD.layout')
@section('title', 'Dividend records')
@section('content')
<div class="breadcrumb">Tax records / Schedule D</div>
<div class="page-head">
    <div><h1>Dividend records</h1><p class="subtitle">Manage dividend payments, withholding amounts and supporting spreadsheet imports.</p></div>
    @can('schedule-d.manage')<a class="button primary" href="{{ route('schedule-d.create') }}">+ New dividend record</a>@endcan
</div>
<div class="notice"><strong>Demonstration environment.</strong> Use synthetic records only; this module does not submit tax filings.</div>
@can('schedule-d.import')
<section class="panel">
    <div class="panel-top"><div><h2>Import spreadsheet</h2><p class="hint">Upload validated dividend records using the seven-column template.</p></div>
        <a class="button" href="{{ route('schedule-d.template') }}">Download CSV template</a>
    </div>
    <form method="POST" enctype="multipart/form-data" action="{{ route('schedule-d.import') }}">
        @csrf
        <label class="label" for="file">Select spreadsheet</label>
        <div class="upload-row"><input type="file" id="file" name="file" accept=".csv,.xlsx,.xls,.ods" required><button class="button primary" type="submit">Validate &amp; import</button></div>
        <p class="hint">CSV, XLSX, XLS or ODS · 10 MB maximum · 5,000 rows · all rows must pass validation.</p>
    </form>
</section>
@endcan
<section class="panel table-panel">
    <div class="table-head">
        <div class="panel-top">
            <div><h2>All dividend records</h2><p class="hint">{{ $records->total() }} active record(s)</p></div>
            <form class="search" method="GET" action="{{ route('schedule-d.index') }}">
                <input name="q" value="{{ $search }}" aria-label="Search dividend records" placeholder="Search by reference, TIN or name" maxlength="100">
                <button class="button" type="submit">Search</button>
                @if($search !== '')<a class="button" href="{{ route('schedule-d.index') }}">Clear</a>@endif
            </form>
        </div>
    </div>
    <div class="table-scroll"><table class="records">
        <thead><tr><th>Reference / recipient</th><th>Recipient TIN</th><th>Payment date</th><th>Currency</th><th class="numeric">Gross</th><th class="numeric">Withheld</th><th class="numeric">Net</th><th>Actions</th></tr></thead>
        <tbody>
            @forelse($records as $record)
            <tr>
                <td><a class="link" href="{{ route('schedule-d.show', $record) }}">{{ $record->reference }}</a><div class="secondary">{{ $record->recipient_name }}</div></td>
                <td>{{ $record->recipient_tin }}</td><td>{{ $record->payment_date->format('Y-m-d') }}</td><td><span class="status">{{ $record->currency }}</span></td>
                <td class="numeric">{{ $record->gross_amount }}</td><td class="numeric">{{ $record->withheld_amount }}</td><td class="numeric">{{ $record->net_amount }}</td>
                <td><div class="actions"><a class="button small" href="{{ route('schedule-d.show', $record) }}">View</a>@can('schedule-d.manage')<a class="button small" href="{{ route('schedule-d.edit', $record) }}">Edit</a>@endcan</div></td>
            </tr>
            @empty<tr><td class="empty" colspan="8">No matching dividend records. Create a record or import the synthetic sample.</td></tr>@endforelse
        </tbody>
    </table></div>
    <div class="page-foot"><span>Showing {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} of {{ $records->total() }}</span>{{ $records->links('scheduleD.pagination') }}</div>
</section>
@endsection
