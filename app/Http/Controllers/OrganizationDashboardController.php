<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\School;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrganizationDashboardController extends Controller
{
    public function __invoke(Request $request, Organization $organization): View
    {
        $academicSessionSchools = $organization->schools()
            ->orderBy('name')
            ->get()
            ->filter(fn (School $school): bool => $request->user()->can(
                'viewAny',
                [AcademicSession::class, $school],
            ))
            ->values();

        return view('dashboard', [
            'scopeName' => $organization->name,
            'scopeDescription' => 'Organization access is limited to authorized tenant administrators and platform administrators.',
            'roles' => $request->user()->assignedRoleNames(),
            'academicSessionSchools' => $academicSessionSchools,
        ]);
    }
}
