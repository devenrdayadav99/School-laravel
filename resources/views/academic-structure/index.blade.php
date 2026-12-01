@extends('layouts.erp')
@section('title', 'Academic structure · '.$school->name)
@section('content')
<section class="structure-page">
    <header class="academic-page-heading"><div><p class="eyebrow">{{ $school->organization->name }} · {{ $school->name }}</p><h1>Academic structure</h1><p class="muted">Manage school-specific sessions, classes, streams, and sections.</p></div></header>
    <nav class="structure-nav" aria-label="Academic structure navigation">
        <a class="structure-nav-card" href="{{ route('schools.academic-sessions.index', $school) }}"><strong>Academic sessions</strong><span>Set dates and select the active session</span></a>
        <a class="structure-nav-card" href="{{ route('schools.academic-structure.classes', $school) }}"><strong>Classes</strong><span>{{ $school->academic_classes_count }} classes · order and availability</span></a>
        <a class="structure-nav-card" href="{{ route('schools.academic-structure.streams', $school) }}"><strong>Streams</strong><span>{{ $school->academic_streams_count }} streams · assign to classes</span></a>
        <a class="structure-nav-card" href="{{ route('schools.academic-structure.sections', $school) }}"><strong>Sections</strong><span>{{ $school->academic_sections_count }} sections · connect class and session</span></a>
    </nav>
    <h2 class="structure-subheading">Sessions</h2>
    @forelse ($sessions as $session)
        <article class="structure-card"><div><strong>{{ $session->name }}</strong><p class="muted">{{ $session->start_date->format('M j, Y') }} – {{ $session->end_date->format('M j, Y') }}</p></div><span class="academic-status {{ $session->is_active ? 'is-active' : 'is-inactive' }}">{{ $session->is_active ? 'Active' : 'Inactive' }}</span></article>
    @empty
        <div class="academic-empty-state"><p class="muted">Create a session before adding sections.</p><a class="button button-primary" href="{{ route('schools.academic-sessions.create', $school) }}">Add session</a></div>
    @endforelse
</section>
@endsection
