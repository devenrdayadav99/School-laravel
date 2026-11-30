@extends('layouts.erp')

@section('title', 'Edit Academic Session')

@section('content')
    <section class="academic-form-card" aria-labelledby="session-form-title">
        <p class="eyebrow">{{ $school->name }}</p>
        <h1 id="session-form-title">Edit academic session</h1>
        <p class="muted">Changing session details will not alter its active status or remove its records.</p>

        @if ($errors->any())
            <div class="academic-error-summary" role="alert">Please correct the highlighted fields.</div>
        @endif

        <form method="POST" action="{{ route('schools.academic-sessions.update', [$school, $academicSession]) }}">
            @csrf
            @method('PUT')
            @include('academic-sessions._form', ['submitLabel' => 'Save changes'])
        </form>
    </section>
@endsection
