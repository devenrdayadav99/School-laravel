@extends('layouts.erp')
@section('title', ($school->exists ? 'Edit school' : 'Add school').' · School ERP')
@section('content')
<section class="structure-form-card">
    <p class="eyebrow">{{ $organization->name }}</p><h1>{{ $school->exists ? 'Edit school' : 'Add school' }}</h1><p class="muted">School IDs and existing academic records remain unchanged.</p>
    @if ($errors->any())<div class="academic-error-summary" role="alert">Please check the highlighted fields.</div>@endif
    <form method="POST" action="{{ $school->exists ? route('organizations.schools.update', [$organization, $school->id]) : route('organizations.schools.store', $organization) }}">
        @csrf @if($school->exists) @method('PUT') @endif
        <div class="structure-form-grid">
            @foreach (['name' => 'School name', 'code' => 'School code', 'type' => 'School type', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'phone' => 'Phone', 'email' => 'Email'] as $field => $label)
                <div class="academic-field {{ in_array($field, ['address', 'name']) ? 'academic-field-full' : '' }}"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') }}" value="{{ old($field, $school->{$field}) }}" @if(in_array($field, ['name','code'])) required @endif maxlength="255" autocomplete="{{ $field === 'email' ? 'email' : 'off' }}">@error($field)<p class="academic-error">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
        <div class="academic-form-actions"><button class="button button-primary" type="submit">{{ $school->exists ? 'Save school' : 'Create school' }}</button><a class="button button-secondary" href="{{ route('organizations.schools.index', $organization) }}">Cancel</a></div>
    </form>
</section>
@endsection
