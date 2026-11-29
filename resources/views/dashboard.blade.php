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
        <p class="placeholder-note">This is an access and authentication placeholder. ERP tools will be added in later approved phases.</p>
    </section>
@endsection
