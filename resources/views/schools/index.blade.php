@extends('layouts.erp')
@section('title', 'Schools · '.$organization->name)
@section('content')
<section class="structure-page">
    <header class="academic-page-heading"><div><p class="eyebrow">{{ $organization->name }}</p><h1>School management</h1><p class="muted">Schools and campuses in this organization.</p></div><a class="button button-primary academic-heading-button" href="{{ route('organizations.schools.create', $organization) }}">Add school</a></header>
    <form class="structure-search" method="GET"><label for="school-search">Search schools</label><input id="school-search" name="q" value="{{ request('q') }}" placeholder="Name, code, or city"><button class="button button-secondary" type="submit">Search</button>@if(request('q'))<a class="academic-back-link" href="{{ route('organizations.schools.index', $organization) }}">Clear</a>@endif</form>
    <div class="structure-list">
        @forelse ($schools as $managedSchool)
            <article class="structure-card">
                <div class="structure-card-main"><h2>{{ $managedSchool->name }}</h2><p class="muted">{{ $managedSchool->code ?: 'No code' }} · {{ $managedSchool->type ?: 'School' }} · {{ $managedSchool->city ?: 'Location not set' }}</p><span class="academic-status {{ $managedSchool->status === 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($managedSchool->status) }}</span></div>
                <div class="structure-actions"><a class="button button-secondary" href="{{ route('organizations.schools.edit', [$organization, $managedSchool->id]) }}">Edit details</a><a class="button button-secondary" href="{{ route('schools.academic-structure.index', $managedSchool) }}">Academic structure</a><form method="POST" action="{{ route('organizations.schools.status', [$organization, $managedSchool->id]) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $managedSchool->status === 'active' ? 'inactive' : 'active' }}"><button class="button button-secondary" type="submit">{{ $managedSchool->status === 'active' ? 'Deactivate' : 'Activate' }}</button></form></div>
            </article>
        @empty
            <div class="academic-empty-state"><h2>No schools yet</h2><p class="muted">Add the first campus to this organization.</p></div>
        @endforelse
    </div>
    <nav class="academic-pagination">{{ $schools->links() }}</nav>
</section>
@endsection
