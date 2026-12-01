@extends('layouts.erp')
@section('title', $student->name.' · '.$school->name)
@section('content')
<section class="student-page">
    <header class="student-profile-heading">
        <div class="student-profile-identity">
            @if($student->photo_path)<img class="student-profile-photo" src="{{ route('schools.students.photo', [$school, $student]) }}" alt="Photo of {{ $student->name }}">@else<div class="student-profile-photo student-avatar-empty" aria-hidden="true">{{ mb_substr($student->name, 0, 1) }}</div>@endif
            <div><p class="eyebrow">{{ $school->name }} · {{ $student->scholar_number }}</p><h1>{{ $student->name }}</h1><span class="student-status status-{{ $student->status }}">{{ ucfirst($student->status) }}</span></div>
        </div>
        <div class="student-heading-actions"><a class="button button-secondary" href="{{ route('schools.students.edit', [$school, $student]) }}">Edit profile</a><a class="button button-secondary" href="{{ route('schools.students.index', $school) }}">Student list</a></div>
    </header>

    @if($student->currentAcademicRecord)
        <section class="student-info-card"><h2>Current academic assignment</h2><dl class="student-detail-grid"><div><dt>Session</dt><dd>{{ $student->currentAcademicRecord->academicSession->name }}</dd></div><div><dt>Class</dt><dd>{{ $student->currentAcademicRecord->academicClass->name }}</dd></div><div><dt>Stream</dt><dd>{{ $student->currentAcademicRecord->academicStream?->name ?: '—' }}</dd></div><div><dt>Section</dt><dd>{{ $student->currentAcademicRecord->academicSection->name }}</dd></div><div><dt>Since</dt><dd>{{ $student->currentAcademicRecord->start_date->format('d M Y') }}</dd></div></dl></section>
    @else
        <section class="student-info-card"><h2>No current academic assignment</h2><p class="muted">Add a placement below to reactivate this student.</p></section>
    @endif

    <section class="student-info-card"><h2>Student and family details</h2><dl class="student-detail-grid"><div><dt>Date of birth</dt><dd>{{ $student->date_of_birth->format('d M Y') }}</dd></div><div><dt>Gender</dt><dd>{{ ucfirst($student->gender) }}</dd></div><div><dt>Admission date</dt><dd>{{ $student->admission_date->format('d M Y') }}</dd></div><div><dt>Father</dt><dd>{{ $student->father_name ?: '—' }}</dd></div><div><dt>Mother</dt><dd>{{ $student->mother_name ?: '—' }}</dd></div><div><dt>Guardian</dt><dd>{{ $student->guardian_name ?: '—' }}</dd></div><div><dt>Guardian mobile</dt><dd>{{ $student->guardian_mobile ?: '—' }}</dd></div><div><dt>Category</dt><dd>{{ $student->category ?: '—' }}</dd></div><div><dt>Religion</dt><dd>{{ $student->religion ?: '—' }}</dd></div><div><dt>Previous school</dt><dd>{{ $student->previous_school ?: '—' }}</dd></div><div class="student-detail-wide"><dt>Address</dt><dd>{{ $student->address ?: '—' }}</dd></div></dl></section>

    <section class="student-info-card"><h2>Student status</h2><form class="student-inline-form" method="POST" action="{{ route('schools.students.status', [$school, $student]) }}">@csrf @method('PATCH')<label class="student-field">Status<select name="status" required>@foreach(['active' => 'Active', 'inactive' => 'Inactive', 'transferred' => 'Transferred', 'left' => 'Left'] as $value => $label)<option value="{{ $value }}" @selected($student->status === $value)>{{ $label }}</option>@endforeach</select></label><label class="student-field">Effective date<input type="date" name="effective_date" value="{{ now()->toDateString() }}"></label><button class="button button-secondary" type="submit">Update status</button></form></section>

    <section class="student-info-card"><h2>Promote or transfer class</h2><p class="muted">A new placement closes the current record and appends a history entry; previous assignments remain available below.</p><form class="student-form-card student-placement-form" method="POST" action="{{ route('schools.students.academic-records.store', [$school, $student]) }}">
        @csrf
        <div class="student-form-grid"><label class="student-field">Academic session<select name="academic_session_id" required><option value="">Choose session</option>@foreach($options['sessions'] as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label><label class="student-field">Class<select name="academic_class_id" required><option value="">Choose class</option>@foreach($options['classes'] as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label><label class="student-field">Stream<select name="academic_stream_id"><option value="">No stream</option>@foreach($options['streams'] as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label><label class="student-field">Section<select name="academic_section_id" required><option value="">Choose section</option>@foreach($options['sections'] as $item)<option value="{{ $item->id }}">{{ $item->academicClass->name }} {{ $item->name }} · {{ $item->academicSession->name }}{{ $item->academicStream ? ' · '.$item->academicStream->name : '' }}</option>@endforeach</select></label><label class="student-field">Effective date<input type="date" name="effective_date" required value="{{ now()->toDateString() }}"></label><label class="student-field">Change type<select name="change_type" required><option value="promotion">Promotion</option><option value="transfer">Class / section transfer</option><option value="readmission">Readmission</option></select></label></div>
        <button class="button button-primary" type="submit">Save new academic placement</button>
    </form></section>

    <section class="student-info-card"><div class="student-list-heading"><h2>Academic history</h2><span>{{ $student->academicRecords->count() }} records</span></div><div class="student-history-list">
        @forelse($student->academicRecords as $record)
            <article class="student-history-card"><div><strong>{{ $record->academicClass->name }} {{ $record->academicSection->name }}</strong><p class="muted">{{ $record->academicSession->name }}{{ $record->academicStream ? ' · '.$record->academicStream->name : '' }} · {{ ucfirst($record->change_type) }}</p></div><span>{{ $record->start_date->format('d M Y') }}@if($record->end_date) – {{ $record->end_date->format('d M Y') }}@else · Current @endif</span></article>
        @empty<p class="muted">No academic records found.</p>@endforelse
    </div></section>
</section>
@endsection
