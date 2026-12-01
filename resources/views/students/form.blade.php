@extends('layouts.erp')
@section('title', ($student->exists ? 'Edit student' : 'Add student').' · '.$school->name)
@section('content')
<section class="student-page student-form-page">
    <header class="student-page-heading"><div><p class="eyebrow">{{ $school->organization->name }} · {{ $school->name }}</p><h1>{{ $student->exists ? 'Edit student' : 'Student admission' }}</h1><p class="muted">{{ $student->exists ? 'Update the student profile. Scholar number and academic history remain unchanged.' : 'Create a student record and assign an initial academic placement.' }}</p></div><a class="button button-secondary" href="{{ $student->exists ? route('schools.students.show', [$school, $student]) : route('schools.students.index', $school) }}">Back</a></header>
    <form class="student-form-card" method="POST" enctype="multipart/form-data" action="{{ $student->exists ? route('schools.students.update', [$school, $student]) : route('schools.students.store', $school) }}">
        @csrf @if($student->exists) @method('PUT') @endif
        <section class="student-form-section"><h2>Student details</h2>
            @if(!$student->exists)
                <label class="student-field">Admission Number / Scholar Number <span class="optional-note">Leave blank to generate automatically</span><input name="scholar_number" maxlength="40" value="{{ old('scholar_number') }}" autocomplete="off">@error('scholar_number')<span class="student-error">{{ $message }}</span>@enderror</label>
                <p class="student-help">Format: <strong>{{ $numberSetting->number_format }}</strong> · next series number: {{ $numberSetting->next_number }}</p>
            @else
                <div class="student-readonly-number"><span>Scholar number</span><strong>{{ $student->scholar_number }}</strong></div>
            @endif
            <div class="student-form-grid">
                <label class="student-field">Student name<input name="name" required maxlength="255" value="{{ old('name', $student->name) }}" autocomplete="name">@error('name')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Date of birth<input type="date" name="date_of_birth" required value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}">@error('date_of_birth')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Gender<select name="gender" required><option value="">Choose gender</option>@foreach(['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $value => $label)<option value="{{ $value }}" @selected(old('gender', $student->gender) === $value)>{{ $label }}</option>@endforeach</select>@error('gender')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Category<input name="category" maxlength="100" value="{{ old('category', $student->category) }}"></label>
                <label class="student-field">Religion (optional)<input name="religion" maxlength="100" value="{{ old('religion', $student->religion) }}"></label>
                <label class="student-field">Admission date<input type="date" name="admission_date" required value="{{ old('admission_date', $student->admission_date?->format('Y-m-d') ?? now()->toDateString()) }}">@error('admission_date')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Previous school<input name="previous_school" maxlength="255" value="{{ old('previous_school', $student->previous_school) }}"></label>
                <label class="student-field">Student photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp">@if($student->photo_path)<span class="student-help">Upload a new image to replace the current photo.</span>@endif @error('photo')<span class="student-error">{{ $message }}</span>@enderror</label>
            </div>
        </section>

        <section class="student-form-section"><h2>Family and contact</h2><div class="student-form-grid">
            <label class="student-field">Father name<input name="father_name" maxlength="255" value="{{ old('father_name', $student->father_name) }}"></label>
            <label class="student-field">Mother name<input name="mother_name" maxlength="255" value="{{ old('mother_name', $student->mother_name) }}"></label>
            <label class="student-field">Guardian name<input name="guardian_name" maxlength="255" value="{{ old('guardian_name', $student->guardian_name) }}"></label>
            <label class="student-field">Guardian mobile<input type="tel" name="guardian_mobile" maxlength="40" inputmode="tel" value="{{ old('guardian_mobile', $student->guardian_mobile) }}" autocomplete="tel"></label>
            <label class="student-field student-field-wide">Address<textarea name="address" rows="3" maxlength="2000">{{ old('address', $student->address) }}</textarea></label>
        </div></section>

        @if(!$student->exists)
            <section class="student-form-section"><h2>Academic assignment</h2><p class="muted">The session, class, stream, and section must belong to this school and match each other.</p><div class="student-form-grid">
                <label class="student-field">Academic session<select name="academic_session_id" required><option value="">Choose session</option>@foreach($options['sessions'] as $item)<option value="{{ $item->id }}" @selected(old('academic_session_id') == $item->id)>{{ $item->name }}{{ $item->is_active ? ' · Active' : '' }}</option>@endforeach</select>@error('academic_session_id')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Class<select name="academic_class_id" required><option value="">Choose class</option>@foreach($options['classes'] as $item)<option value="{{ $item->id }}" @selected(old('academic_class_id') == $item->id)>{{ $item->name }}</option>@endforeach</select>@error('academic_class_id')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Stream (optional)<select name="academic_stream_id"><option value="">No stream</option>@foreach($options['streams'] as $item)<option value="{{ $item->id }}" @selected(old('academic_stream_id') == $item->id)>{{ $item->name }}</option>@endforeach</select>@error('academic_stream_id')<span class="student-error">{{ $message }}</span>@enderror</label>
                <label class="student-field">Section<select name="academic_section_id" required><option value="">Choose section</option>@foreach($options['sections'] as $item)<option value="{{ $item->id }}" @selected(old('academic_section_id') == $item->id)>{{ $item->academicClass->name }} {{ $item->name }} · {{ $item->academicSession->name }}{{ $item->academicStream ? ' · '.$item->academicStream->name : '' }}</option>@endforeach</select>@error('academic_section_id')<span class="student-error">{{ $message }}</span>@enderror</label>
            </div></section>
        @endif
        <div class="student-form-actions"><button class="button button-primary" type="submit">{{ $student->exists ? 'Save changes' : 'Admit student' }}</button><a class="button button-secondary" href="{{ $student->exists ? route('schools.students.show', [$school, $student]) : route('schools.students.index', $school) }}">Cancel</a></div>
    </form>
</section>
@endsection
