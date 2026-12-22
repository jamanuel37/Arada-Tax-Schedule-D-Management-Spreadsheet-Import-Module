@extends('scheduleD.layout')
@section('title', 'Dividend record')
@section('content')
<div class="breadcrumb"><a href="{{ route('schedule-d.index') }}">Dividend records</a> / {{ $record->reference }}</div>
<div class="page-head"><div><h1>{{ $record->reference }}</h1><p class="subtitle">{{ $record->recipient_name }}</p></div><div class="actions">@can('schedule-d.manage')<a class="button primary" href="{{ route('schedule-d.edit', $record) }}">Edit record</a>@endcan<a class="button" href="{{ route('schedule-d.index') }}">Back to records</a></div></div>
<section class="panel form-panel">
    <h2>Dividend payment</h2>
    <div class="amounts"><div><span>Gross dividend</span><strong>{{ $record->gross_amount }}</strong> {{ $record->currency }}</div><div><span>Withheld amount</span><strong>{{ $record->withheld_amount }}</strong> {{ $record->currency }}</div><div><span>Net dividend</span><strong>{{ $record->net_amount }}</strong> {{ $record->currency }}</div></div>
    <dl class="detail-grid"><div><dt>Recipient name</dt><dd>{{ $record->recipient_name }}</dd></div><div><dt>Recipient TIN</dt><dd>{{ $record->recipient_tin }}</dd></div><div><dt>Payment date</dt><dd>{{ $record->payment_date->format('Y-m-d') }}</dd></div><div><dt>Currency</dt><dd>{{ $record->currency }}</dd></div><div><dt>Created</dt><dd>{{ $record->created_at->format('Y-m-d H:i') }}</dd></div><div><dt>Last updated</dt><dd>{{ $record->updated_at->format('Y-m-d H:i') }}</dd></div></dl>
    <p class="hint">Net amount is arithmetic gross minus recorded withholding, not a tax determination.</p>
    @can('schedule-d.manage')
    <form class="form-footer" method="POST" action="{{ route('schedule-d.destroy', $record) }}" onsubmit="return confirm('Archive this record? Its reference cannot be reused.');">
        @csrf @method('DELETE')<button type="submit" class="button danger">Archive record</button><span class="hint">Archived records no longer appear in the active list.</span>
    </form>
    @endcan
</section>
@endsection
