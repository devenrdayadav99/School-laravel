<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicSessionRequest;
use App\Models\AcademicSession;
use App\Models\School;
use App\Services\AcademicSessionActivationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AcademicSessionController extends Controller
{
    public function index(School $school): View
    {
        Gate::authorize('viewAny', [AcademicSession::class, $school]);

        $academicSessions = $school->academicSessions()
            ->with('activeAssignment')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('academic-sessions.index', compact('school', 'academicSessions'));
    }

    public function create(School $school): View
    {
        Gate::authorize('create', [AcademicSession::class, $school]);

        return view('academic-sessions.create', compact('school'));
    }

    public function store(AcademicSessionRequest $request, School $school): RedirectResponse
    {
        $academicSession = new AcademicSession;
        $academicSession->organization_id = $school->organization_id;
        $academicSession->school_id = $school->id;
        $academicSession->fill($request->validated());
        $academicSession->save();

        return redirect()
            ->route('schools.academic-sessions.show', [$school, $academicSession])
            ->with('status', 'Academic session created.');
    }

    public function show(School $school, AcademicSession $academicSession): View
    {
        Gate::authorize('view', $academicSession);
        $academicSession->load('activeAssignment');

        return view('academic-sessions.show', compact('school', 'academicSession'));
    }

    public function edit(School $school, AcademicSession $academicSession): View
    {
        Gate::authorize('update', $academicSession);

        return view('academic-sessions.edit', compact('school', 'academicSession'));
    }

    public function update(
        AcademicSessionRequest $request,
        School $school,
        AcademicSession $academicSession,
    ): RedirectResponse {
        Gate::authorize('update', $academicSession);
        $academicSession->fill($request->validated())->save();

        return redirect()
            ->route('schools.academic-sessions.show', [$school, $academicSession])
            ->with('status', 'Academic session updated.');
    }

    public function updateStatus(
        Request $request,
        School $school,
        AcademicSession $academicSession,
        AcademicSessionActivationService $activationService,
    ): RedirectResponse {
        Gate::authorize('update', $academicSession);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $activationService->setActive(
            $request->user(),
            $school,
            $academicSession,
            (bool) $validated['is_active'],
        );

        return redirect()
            ->route('schools.academic-sessions.show', [$school, $academicSession])
            ->with('status', $validated['is_active'] ? 'Academic session activated.' : 'Academic session deactivated.');
    }
}
