<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Academic Sessions') · School ERP</title>
    <link rel="stylesheet" href="{{ asset('css/erp-auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/academic-sessions.css') }}">
</head>
<body>
    <div class="academic-shell">
        <header class="academic-topbar">
            <a class="academic-brand" href="{{ route('dashboard') }}">School ERP</a>
            <div class="academic-topbar-actions">
                <a class="academic-back-link" href="{{ route('schools.dashboard', $school) }}">{{ $school->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-secondary" type="submit">Sign out</button>
                </form>
            </div>
        </header>

        <main class="academic-main">
            @if (session('status'))
                <p class="academic-notice" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
