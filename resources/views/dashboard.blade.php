@extends('layouts.auth')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-card" aria-labelledby="dashboard-title">
        <header class="dashboard-header">
            <div>
                <p class="eyebrow">School ERP</p>
                <h1 id="dashboard-title">{{ $scopeName }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-secondary" type="submit">Sign out</button>
            </form>
        </header>

        <p class="muted">{{ $scopeDescription }}</p>
        <div class="dashboard-panel">
            <h2>Access assigned</h2>
            <p class="muted">Your current role{{ $roles->count() === 1 ? '' : 's' }}:</p>
            <ul class="role-list">
                @forelse ($roles as $role)
                    <li>{{ $role }}</li>
                @empty
                    <li>No role assigned</li>
                @endforelse
            </ul>
        </div>
        @if (!empty($academicSessionsUrl))
            <div class="dashboard-panel">
                <h2>Academic setup</h2>
                <p class="muted">Manage this school’s academic sessions.</p>
                <a class="button button-secondary" href="{{ $academicSessionsUrl }}">Academic sessions</a>
            </div>
        @endif
        @isset($academicSessionSchools)
            @if ($academicSessionSchools->isNotEmpty())
                <div class="dashboard-panel">
                    <h2>Academic setup</h2>
                    <p class="muted">Choose a school to manage its academic sessions.</p>
                    <ul class="role-list">
                        @foreach ($academicSessionSchools as $academicSessionSchool)
                            <li>
                                <a href="{{ route('schools.academic-sessions.index', $academicSessionSchool) }}">
                                    {{ $academicSessionSchool->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endisset
        <p class="placeholder-note">This is an access and authentication placeholder. ERP tools will be added in later approved phases.</p>
    </section>
@endsection
