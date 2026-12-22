@extends('scheduleD.layout')
@section('title', 'New dividend record')
@section('content')
<div class="breadcrumb"><a href="{{ route('schedule-d.index') }}">Dividend records</a> / New record</div>
<div class="page-head"><div><h1>New dividend record</h1><p class="subtitle">Enter the payment information. All fields are required.</p></div></div>
<section class="panel form-panel">
    <h2>Payment details</h2><p class="hint">Enter dividend payment details. The system does not calculate statutory tax.</p>
    <form method="POST" action="{{ route('schedule-d.store') }}">
        @include('scheduleD.form')
        <div class="form-footer"><button class="button primary" type="submit">Create record</button><a class="button" href="{{ route('schedule-d.index') }}">Cancel</a></div>
    </form>
</section>
@endsection
