<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Schedule D') | Arada Tax</title>
    <link rel="stylesheet" href="{{ asset('css/schedule-d.css') }}">
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('schedule-d.index') }}">Arada Tax <small>Schedule D · Dividends</small></a>
    @auth
        <div class="identity"><span>{{ auth()->user()->customer?->company_name }} · {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    @endauth
</header>
<main class="shell">
    @if(session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="errors" role="alert"><strong>Please correct the following:</strong><ul>
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul></div>
    @endif
    @yield('content')
</main>
</body>
</html>
