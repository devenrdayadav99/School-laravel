@extends('layouts.erp')

@section('title', 'Academic Sessions')

@section('content')
    <section aria-labelledby="sessions-title">
        <header class="academic-page-heading">
            <div>
                <p class="eyebrow">Academic setup · {{ $school->name }}</p>
                <h1 id="sessions-title">Academic sessions</h1>
                <p class="muted">Create and manage this school’s session dates and active session.</p>
            </div>
            <a class="button button-primary academic-heading-button" href="{{ route('schools.academic-sessions.create', $school) }}">
                Add session
            </a>
        </header>

        @if ($academicSessions->isEmpty())
            <div class="academic-empty-state">
                <h2>No academic sessions yet</h2>
                <p class="muted">Add a session using the name and date range set by your school.</p>
                <a class="button button-primary" href="{{ route('schools.academic-sessions.create', $school) }}">Create first session</a>
            </div>
        @else
            <div class="academic-session-list">
                @foreach ($academicSessions as $academicSession)
                    <article class="academic-session-card">
                        <div class="academic-session-main">
                            <div class="academic-session-title-row">
                                <h2>
                                    <a href="{{ route('schools.academic-sessions.show', [$school, $academicSession]) }}">
                                        {{ $academicSession->name }}
                                    </a>
                                </h2>
                                <span class="academic-status {{ $academicSession->is_active ? 'is-active' : 'is-inactive' }}">
                                    {{ $academicSession->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <p class="academic-date-range">
                                {{ $academicSession->start_date->format('M j, Y') }} – {{ $academicSession->end_date->format('M j, Y') }}
                            </p>
                        </div>
                        <div class="academic-session-actions">
                            <a class="button button-secondary" href="{{ route('schools.academic-sessions.edit', [$school, $academicSession]) }}">Edit</a>
                            <form method="POST" action="{{ route('schools.academic-sessions.status', [$school, $academicSession]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $academicSession->is_active ? '0' : '1' }}">
                                <button class="button {{ $academicSession->is_active ? 'button-secondary' : 'button-primary' }}" type="submit">
                                    {{ $academicSession->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <nav class="academic-pagination" aria-label="Academic session pages">
                {{ $academicSessions->links() }}
            </nav>
        @endif
    </section>
@endsection
