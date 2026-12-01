<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SchoolDashboardController extends Controller
{
    public function __invoke(Request $request, School $school): View
    {
        $user = $request->user();
        $organization = $school->organization;
        $organizationItems = $organization && ($user->can('view', $organization)
            || $user->can('manageSchools', $organization)
            || $user->can('manageUsers', $organization))
            ? collect([[
                'organization' => $organization,
                'can_view' => $user->can('view', $organization),
                'can_manage_schools' => $user->can('manageSchools', $organization),
                'can_manage_users' => $user->can('manageUsers', $organization),
                'can_manage_students' => $user->can('manageStudents', $organization),
            ]])
            : collect();
        $schoolItems = collect([[
            'school' => $school,
            'can_manage_schools' => $organization !== null && $user->can('manageSchools', $organization),
            'can_manage_sessions' => $school->status === 'active'
                && $user->can('viewAny', [AcademicSession::class, $school]),
            'can_manage_structure' => $school->status === 'active'
                && $user->can('manageAcademicStructure', $school),
            'can_manage_users' => $school->status === 'active'
                && $user->can('manageUsers', $school),
            'can_manage_students' => $school->status === 'active'
                && $user->can('viewAny', [Student::class, $school]),
        ]]);

        return view('dashboard', [
            'scopeName' => $school->name,
            'scopeDescription' => 'School access is limited to this campus and authorized organization administrators.',
            'roles' => $user->assignedRoleNames(),
            'organizationItems' => $organizationItems,
            'schoolItems' => $schoolItems,
            'can_manage_any_users' => $organizationItems->contains(fn (array $item): bool => $item['can_manage_users'])
                || $schoolItems->contains(fn (array $item): bool => $item['can_manage_users']),
            'can_manage_any_students' => $organizationItems->contains(fn (array $item): bool => $item['can_manage_students'])
                || $schoolItems->contains(fn (array $item): bool => $item['can_manage_students']),
        ]);
    }
}
