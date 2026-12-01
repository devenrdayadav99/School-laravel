<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Academic Sessions') · School ERP</title>
    <link rel="stylesheet" href="{{ asset('css/erp-auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/academic-sessions.css') }}">
    <link rel="stylesheet" href="{{ asset('css/academic-structure.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-module.css') }}">
</head>
<body>
    <div class="academic-shell">
        <header class="academic-topbar">
            <a class="academic-brand" href="{{ route('dashboard') }}">School ERP</a>
            <div class="academic-topbar-actions">
                @if (isset($school) && $school->exists)
                    <a class="academic-back-link" href="{{ route('schools.dashboard', $school) }}">{{ $school->name }}</a>
                @elseif (isset($organization))
                    <a class="academic-back-link" href="{{ route('organizations.dashboard', $organization) }}">{{ $organization->name }}</a>
                @endif
                @if (isset($school) && $school->exists && auth()->user()?->can('manageAcademicStructure', $school))
                    <a class="button button-secondary" href="{{ route('schools.academic-structure.index', $school) }}">Academic structure</a>
                @endif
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
