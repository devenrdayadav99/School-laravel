@extends('layouts.erp')

@section('title', 'Add Academic Session')

@section('content')
    <section class="academic-form-card" aria-labelledby="session-form-title">
        <p class="eyebrow">{{ $school->name }}</p>
        <h1 id="session-form-title">Add academic session</h1>
        <p class="muted">Session names are configurable for your school.</p>

        @if ($errors->any())
            <div class="academic-error-summary" role="alert">Please correct the highlighted fields.</div>
        @endif

        <form method="POST" action="{{ route('schools.academic-sessions.store', $school) }}">
            @csrf
            @include('academic-sessions._form', ['academicSession' => null, 'submitLabel' => 'Create session'])
        </form>
    </section>
@endsection
