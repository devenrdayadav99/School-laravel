@extends('layouts.auth')

@section('title', 'Dashboard')
@section('page_class', 'dashboard-shell')

@section('content')
<div class="erp-dashboard">
    <details class="dashboard-mobile-menu">
        <summary>☰ Menu <span>Open dashboard navigation</span></summary>
        <nav aria-label="Dashboard navigation">
            @if($organizationItems->isNotEmpty())<a href="#organizations">Organizations</a>@endif
            @if($schoolItems->isNotEmpty())<a href="#schools">Schools / Academies</a>@endif
            @if($schoolItems->contains(fn ($item) => $item['can_manage_sessions']))<a href="#sessions">Academic Sessions</a>@endif
            @if($schoolItems->contains(fn ($item) => $item['can_manage_structure']))
                <a href="#classes">Classes</a><a href="#streams">Streams</a><a href="#sections">Sections</a>
            @endif
            @if($can_manage_any_students)<a href="#students">Students</a>@endif
            @if($can_manage_any_users)<a href="#users-roles">Users &amp; Roles</a>@endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </nav>
    </details>

    <aside class="dashboard-sidebar" aria-label="Dashboard navigation">
        <a class="dashboard-brand" href="{{ route('dashboard') }}"><span class="dashboard-brand-mark">S</span><span>School ERP<small>Management</small></span></a>
        <nav>
            @if($organizationItems->isNotEmpty())<a href="#organizations"><span>🏢</span> Organizations</a>@endif
            @if($schoolItems->isNotEmpty())<a href="#schools"><span>🏫</span> Schools / Academies</a>@endif
            @if($schoolItems->contains(fn ($item) => $item['can_manage_sessions']))<a href="#sessions"><span>📅</span> Academic Sessions</a>@endif
            @if($schoolItems->contains(fn ($item) => $item['can_manage_structure']))
                <a href="#classes"><span>📚</span> Classes</a><a href="#streams"><span>🧭</span> Streams</a><a href="#sections"><span>👥</span> Sections</a>
            @endif
            @if($can_manage_any_students)<a href="#students"><span>🎓</span> Students</a>@endif
            @if($can_manage_any_users)<a href="#users-roles"><span>🔐</span> Users &amp; Roles</a>@endif
        </nav>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-secondary" type="submit">Sign out</button></form>
    </aside>

    <main class="dashboard-main">
        @if(session('status'))<p class="dashboard-notice" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="dashboard-errors" role="alert"><strong>Please review the form:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <header class="dashboard-welcome">
            <div><p class="eyebrow">Platform workspace</p><h1>{{ $scopeName }}</h1><p class="muted">{{ $scopeDescription }}</p></div>
            <div class="dashboard-role-chip">{{ $roles->join(' · ') ?: 'No role assigned' }}</div>
        </header>

        @if($organizationItems->isNotEmpty())
            <section id="organizations" class="dashboard-section" aria-labelledby="organizations-heading">
                <div class="dashboard-section-heading"><div><p class="eyebrow">Tenant management</p><h2 id="organizations-heading">Organizations</h2><p class="muted">Open an organization dashboard or manage its schools.</p></div></div>
                <div class="dashboard-card-grid">
                    @foreach($organizationItems as $item)
                        @php($organization = $item['organization'])
                        <article class="module-card">
                            <div class="module-card-heading"><span class="module-icon">🏢</span><span class="module-status">{{ ucfirst($organization->status) }}</span></div>
                            <h3>{{ $organization->name }}</h3>
                            <p class="muted">Organization workspace and tenant settings.</p>
                            <div class="module-actions">
                                @if($item['can_view'])<a class="button button-secondary" href="{{ route('organizations.dashboard', $organization) }}">Open organization</a>@endif
                                @if($item['can_manage_schools'])
                                    <a class="button button-primary" href="{{ route('organizations.schools.index', $organization) }}">Manage schools</a>
                                    <a class="button button-secondary" href="{{ route('organizations.schools.create', $organization) }}">Add School</a>
                                @endif
                                @if($item['can_manage_students'])<a class="button button-secondary" href="{{ route('organizations.students.index', $organization) }}">Manage Students</a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($schoolItems->isNotEmpty())
            <section id="schools" class="dashboard-section" aria-labelledby="schools-heading">
                <div class="dashboard-section-heading"><div><p class="eyebrow">Campus selector</p><h2 id="schools-heading">Schools / Academies</h2><p class="muted">Select a school to open its authorized tools.</p></div></div>
                <div class="dashboard-card-grid school-grid">
                    @foreach($schoolItems as $item)
                        @php($school = $item['school'])
                        <article class="module-card school-module-card {{ $school->status !== 'active' ? 'is-inactive' : '' }}">
                            <div class="module-card-heading"><span class="module-icon">🏫</span><span class="module-status">{{ ucfirst($school->status) }}</span></div>
                            <p class="school-organization">{{ $school->organization->name }}</p>
                            <h3>{{ $school->name }}</h3>
                            <p class="muted">{{ $school->code ?? 'School campus' }}</p>
                            <div class="module-actions">
                                <a class="button button-secondary" href="{{ route('schools.dashboard', $school) }}">Open school</a>
                                @if($item['can_manage_schools'])<a class="button button-secondary" href="{{ route('organizations.schools.edit', [$school->organization, $school]) }}">Edit school</a>@endif
                                @if($item['can_manage_sessions'])<a id="sessions-school-{{ $school->id }}" class="button button-primary" href="{{ route('schools.academic-sessions.index', $school) }}">Manage Sessions</a>@endif
                                @if($item['can_manage_structure'])
                                    <a id="classes-school-{{ $school->id }}" class="button button-secondary" href="{{ route('schools.academic-structure.classes', $school) }}">Manage Classes</a>
                                    <a id="streams-school-{{ $school->id }}" class="button button-secondary" href="{{ route('schools.academic-structure.streams', $school) }}">Manage Streams</a>
                                    <a id="sections-school-{{ $school->id }}" class="button button-secondary" href="{{ route('schools.academic-structure.sections', $school) }}">Manage Sections</a>
                                @endif
                                @if($item['can_manage_students'])<a class="button button-primary" href="{{ route('schools.students.index', $school) }}">Manage Students</a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            @if($schoolItems->contains(fn ($item) => $item['can_manage_sessions']))
                <section id="sessions" class="dashboard-section module-summary"><p class="eyebrow">School-level tools</p><h2>Academic Sessions</h2><p class="muted">Open sessions for an authorized school:</p><div class="module-shortcuts">@foreach($schoolItems as $item)@if($item['can_manage_sessions'])<a href="{{ route('schools.academic-sessions.index', $item['school']) }}">{{ $item['school']->name }} · Manage Sessions</a>@endif @endforeach</div></section>
            @endif
            @if($schoolItems->contains(fn ($item) => $item['can_manage_structure']))
                <section id="classes" class="dashboard-section module-summary"><p class="eyebrow">Academic structure</p><h2>Classes</h2><p class="muted">Open class lists for an authorized school:</p><div class="module-shortcuts">@foreach($schoolItems as $item)@if($item['can_manage_structure'])<a href="{{ route('schools.academic-structure.classes', $item['school']) }}">{{ $item['school']->name }} · Manage Classes</a>@endif @endforeach</div></section>
                <section id="streams" class="dashboard-section module-summary"><p class="eyebrow">Academic structure</p><h2>Streams</h2><p class="muted">Configure streams and their applicable classes:</p><div class="module-shortcuts">@foreach($schoolItems as $item)@if($item['can_manage_structure'])<a href="{{ route('schools.academic-structure.streams', $item['school']) }}">{{ $item['school']->name }} · Manage Streams</a>@endif @endforeach</div></section>
                <section id="sections" class="dashboard-section module-summary"><p class="eyebrow">Academic structure</p><h2>Sections</h2><p class="muted">Sections are assigned to a school, class, and academic session:</p><div class="module-shortcuts">@foreach($schoolItems as $item)@if($item['can_manage_structure'])<a href="{{ route('schools.academic-structure.sections', $item['school']) }}">{{ $item['school']->name }} · Manage Sections</a>@endif @endforeach</div></section>
            @endif
            @if($can_manage_any_students)
                <section id="students" class="dashboard-section module-summary"><p class="eyebrow">Admissions and records</p><h2>Students</h2><p class="muted">Student lists, admission, profiles, and academic history are available for authorized schools.</p><div class="module-shortcuts">@foreach($schoolItems as $item)@if($item['can_manage_students'])<a href="{{ route('schools.students.index', $item['school']) }}">{{ $item['school']->name }} · Manage Students</a>@endif @endforeach @foreach($organizationItems as $item)@if($item['can_manage_students'])<a href="{{ route('organizations.students.index', $item['organization']) }}">{{ $item['organization']->name }} · All students</a>@endif @endforeach</div></section>
            @endif
        @endif

        @if($can_manage_any_users)
            <section id="users-roles" class="dashboard-section" aria-labelledby="users-heading">
                <div class="dashboard-section-heading"><div><p class="eyebrow">Access administration</p><h2 id="users-heading">Users &amp; Roles</h2><p class="muted">Create accounts through existing authorized organization and school provisioning routes.</p></div></div>
                <div class="dashboard-card-grid">
                    @foreach($organizationItems as $item)
                        @if($item['can_manage_users'])
                            @php($organization = $item['organization'])
                            <article class="module-card"><h3>{{ $organization->name }}</h3><p class="muted">Add an organization administrator or parent account.</p>
                                <form class="dashboard-provision-form" method="POST" action="{{ route('organizations.users.store', $organization) }}">
                                    @csrf
                                    <label>Name<input name="name" required maxlength="255" autocomplete="name" value="{{ old('name') }}"></label>
                                    <label>Email<input name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}"></label>
                                    <label>Role<select name="role" required><option value="organization_admin">Organization Admin</option><option value="parent">Parent</option></select></label>
                                    <button class="button button-primary" type="submit">Create organization user</button>
                                </form>
                            </article>
                        @endif
                    @endforeach
                    @foreach($schoolItems as $item)
                        @if($item['can_manage_users'])
                            @php($school = $item['school'])
                            <article class="module-card"><h3>{{ $school->name }}</h3><p class="muted">Add school staff or student accounts.</p>
                                <form class="dashboard-provision-form" method="POST" action="{{ route('schools.users.store', $school) }}">
                                    @csrf
                                    <label>Name<input name="name" required maxlength="255" autocomplete="name" value="{{ old('name') }}"></label>
                                    <label>Email<input name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email') }}"></label>
                                    <label>Role<select name="role" required><option value="office_manager">Office Manager</option><option value="teacher">Teacher</option><option value="student">Student</option></select></label>
                                    <button class="button button-primary" type="submit">Create school user</button>
                                </form>
                            </article>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if($schoolItems->isEmpty() && $organizationItems->isEmpty())
            <section class="dashboard-empty"><h2>No management access is assigned</h2><p class="muted">Contact your organization administrator to request the appropriate role.</p></section>
        @endif
        <p class="dashboard-footer">School and tenant access is checked again on every module request.</p>
    </main>
</div>
@endsection
