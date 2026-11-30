@extends('layouts.erp')

@section('title', $academicSession->name)

@section('content')
    <section class="academic-detail-card" aria-labelledby="session-title">
        <header class="academic-detail-heading">
            <div>
                <p class="eyebrow">{{ $school->name }}</p>
                <div class="academic-session-title-row">
                    <h1 id="session-title">{{ $academicSession->name }}</h1>
                    <span class="academic-status {{ $academicSession->is_active ? 'is-active' : 'is-inactive' }}">
                        {{ $academicSession->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>
            <a class="button button-secondary" href="{{ route('schools.academic-sessions.edit', [$school, $academicSession]) }}">Edit session</a>
        </header>

        <dl class="academic-detail-grid">
            <div>
                <dt>Start date</dt>
                <dd>{{ $academicSession->start_date->format('F j, Y') }}</dd>
            </div>
            <div>
                <dt>End date</dt>
                <dd>{{ $academicSession->end_date->format('F j, Y') }}</dd>
            </div>
        </dl>

        <form class="academic-status-form" method="POST" action="{{ route('schools.academic-sessions.status', [$school, $academicSession]) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="is_active" value="{{ $academicSession->is_active ? '0' : '1' }}">
            <button class="button {{ $academicSession->is_active ? 'button-secondary' : 'button-primary' }}" type="submit">
                {{ $academicSession->is_active ? 'Deactivate session' : 'Activate session' }}
            </button>
            <p class="academic-help">Activating this session deactivates the school’s previous active session and records both events.</p>
        </form>

        <a class="academic-back-link" href="{{ route('schools.academic-sessions.index', $school) }}">Back to sessions</a>
    </section>
@endsection
