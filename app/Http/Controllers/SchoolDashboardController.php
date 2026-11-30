<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\School;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SchoolDashboardController extends Controller
{
    public function __invoke(Request $request, School $school): View
    {
        return view('dashboard', [
            'scopeName' => $school->name,
            'scopeDescription' => 'School access is limited to this campus and authorized organization administrators.',
            'roles' => $request->user()->assignedRoleNames(),
            'academicSessionsUrl' => $request->user()->can('viewAny', [AcademicSession::class, $school])
                ? route('schools.academic-sessions.index', $school)
                : null,
        ]);
    }
}
