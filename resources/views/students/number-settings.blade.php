@extends('layouts.erp')
@section('title', 'Scholar number settings · '.$school->name)
@section('content')
<section class="student-page">
    <header class="student-page-heading"><div><p class="eyebrow">{{ $school->organization->name }} · {{ $school->name }}</p><h1>Scholar number settings</h1><p class="muted">The counter and format are independent for this school. Existing numbers are never changed.</p></div><a class="button button-secondary" href="{{ route('schools.students.index', $school) }}">Student list</a></header>
    <form class="student-form-card" method="POST" action="{{ route('schools.students.number-settings.update', $school) }}">
        @csrf @method('PUT')
        <div class="student-form-grid"><label class="student-field">Prefix<input name="prefix" required maxlength="16" value="{{ old('prefix', $setting->prefix) }}">@error('prefix')<span class="student-error">{{ $message }}</span>@enderror</label><label class="student-field">Number format<input name="number_format" required maxlength="60" value="{{ old('number_format', $setting->number_format) }}"><span class="student-help">Tokens: {prefix}, {year}, {number}</span>@error('number_format')<span class="student-error">{{ $message }}</span>@enderror</label><label class="student-field">Next number<input name="next_number" type="number" min="1" required value="{{ old('next_number', $setting->next_number) }}"></label><label class="student-field">Number padding<input name="padding" type="number" min="1" max="10" required value="{{ old('padding', $setting->padding) }}"><span class="student-help">Example: 4 makes 7 appear as 0007.</span></label></div>
        <div class="student-form-actions"><button class="button button-primary" type="submit">Save number format</button></div>
    </form>
</section>
@endsection
