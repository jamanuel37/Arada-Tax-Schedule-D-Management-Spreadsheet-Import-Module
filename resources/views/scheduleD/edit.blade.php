@extends('scheduleD.layout')
@section('title', 'Edit dividend record')
@section('content')
<div class="breadcrumb"><a href="{{ route('schedule-d.index') }}">Dividend records</a> / {{ $record->reference }} / Edit</div>
<div class="page-head"><div><h1>Edit dividend record</h1><p class="subtitle">Update {{ $record->reference }}.</p></div></div>
<section class="panel form-panel"><h2>Payment details</h2>
    <form method="POST" action="{{ route('schedule-d.update', $record) }}">
        @method('PUT')
        @include('scheduleD.form')
        <div class="form-footer"><button class="button primary" type="submit">Save changes</button><a class="button" href="{{ route('schedule-d.show', $record) }}">Cancel</a></div>
    </form>
</section>
@endsection
