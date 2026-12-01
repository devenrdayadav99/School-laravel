@extends('layouts.erp')
@section('title', 'Students · '.$organization->name)
@section('content')
<section class="student-page">
    <header class="student-page-heading">
        <div><p class="eyebrow">{{ $organization->name }}</p><h1>Students</h1><p class="muted">Search and filter student records in authorized schools.</p></div>
        <div class="student-heading-actions">
            @if($selectedSchool)<a class="button button-primary" href="{{ route('schools.students.create', $selectedSchool) }}">Add Student</a><a class="button button-secondary" href="{{ route('schools.students.number-settings', $selectedSchool) }}">Scholar number settings</a>@endif
        </div>
    </header>

    <form class="student-filter-card" method="GET">
        <div class="student-filter-grid">
            @if($schools->count() > 1 || $selectedSchool === null)
                <label class="student-field">School
                    <select name="school_id"><option value="">All authorized schools</option>@foreach($schools as $option)<option value="{{ $option->id }}" @selected(($filters['school_id'] ?? null) == $option->id)>{{ $option->name }}</option>@endforeach</select>
                </label>
            @endif
            <label class="student-field">Session
                <select name="academic_session_id"><option value="">All sessions</option>@foreach($sessions as $option)<option value="{{ $option->id }}" @selected(($filters['academic_session_id'] ?? null) == $option->id)>{{ $option->name }} · {{ $option->school?->name }}</option>@endforeach</select>
            </label>
            <label class="student-field">Class
                <select name="academic_class_id"><option value="">All classes</option>@foreach($classes as $option)<option value="{{ $option->id }}" @selected(($filters['academic_class_id'] ?? null) == $option->id)>{{ $option->name }} · {{ $option->school?->name }}</option>@endforeach</select>
            </label>
            <label class="student-field">Section
                <select name="academic_section_id"><option value="">All sections</option>@foreach($sections as $option)<option value="{{ $option->id }}" @selected(($filters['academic_section_id'] ?? null) == $option->id)>{{ $option->academicClass->name }} {{ $option->name }} · {{ $option->academicSession->name }}</option>@endforeach</select>
            </label>
            <label class="student-field">Status
                <select name="status"><option value="">All statuses</option>@foreach(['active' => 'Active', 'inactive' => 'Inactive', 'transferred' => 'Transferred', 'left' => 'Left'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>@endforeach</select>
            </label>
        </div>
        <label class="student-search-field">Search name, scholar number, father name, or mobile
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Type a name or number" enterkeyhint="search">
        </label>
        <div class="student-form-actions"><button class="button button-primary" type="submit">Apply filters</button><a class="button button-secondary" href="{{ $selectedSchool ? route('schools.students.index', $selectedSchool) : route('organizations.students.index', $organization) }}">Clear</a></div>
    </form>

    <div class="student-list-heading"><h2>Student records</h2><span>{{ $students->total() }} total</span></div>
    <div class="student-card-list">
        @forelse($students as $student)
            <article class="student-card">
                @if($student->photo_path)<img class="student-avatar" src="{{ route('schools.students.photo', [$student->school, $student]) }}" alt="Photo of {{ $student->name }}">@else<div class="student-avatar student-avatar-empty" aria-hidden="true">{{ mb_substr($student->name, 0, 1) }}</div>@endif
                <div class="student-card-main">
                    <div class="student-card-title"><div><p class="student-scholar-number">{{ $student->scholar_number }}</p><h3>{{ $student->name }}</h3></div><span class="student-status status-{{ $student->status }}">{{ ucfirst($student->status) }}</span></div>
                    <p class="muted">{{ $student->school->name }}@if($student->currentAcademicRecord) · {{ $student->currentAcademicRecord->academicClass->name }} {{ $student->currentAcademicRecord->academicSection->name }} · {{ $student->currentAcademicRecord->academicSession->name }}@endif</p>
                    <p class="muted">Father: {{ $student->father_name ?: '—' }} · Mobile: {{ $student->guardian_mobile ?: '—' }}</p>
                    <a class="button button-secondary student-open-link" href="{{ route('schools.students.show', [$student->school, $student]) }}">View profile</a>
                </div>
            </article>
        @empty
            <div class="student-empty"><h2>No students found</h2><p class="muted">Try another search or add a student to a school.</p>@if($selectedSchool)<a class="button button-primary" href="{{ route('schools.students.create', $selectedSchool) }}">Add Student</a>@endif</div>
        @endforelse
    </div>
    <nav class="student-pagination" aria-label="Student pages">{{ $students->links() }}</nav>
</section>
@endsection
