@extends('scheduleD.layout')
@section('title', 'Sign in')
@section('content')
<section class="login">
    <h1>Sign in</h1><p class="subtitle">Access your authorized Schedule D workspace.</p>
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></div>
        <div><label class="label" for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
        <button class="button primary" type="submit">Sign in</button>
    </form>
    <p class="hint" style="margin-top:16px">For local portfolios, create an account using the documented Artisan command. No default credentials are provided.</p>
</section>
@endsection
