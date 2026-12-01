<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrganizationDashboardController extends Controller
{
    public function __invoke(Request $request, Organization $organization): View
    {
        $user = $request->user();
        $schoolItems = $organization->schools()
            ->with('organization')
            ->orderBy('name')
            ->get()
            ->filter(fn (School $school): bool => $user->can('view', $school))
            ->map(fn (School $school): array => [
                'school' => $school,
                'can_manage_schools' => $user->can('manageSchools', $organization),
                'can_manage_sessions' => $school->status === 'active'
                    && $user->can('viewAny', [AcademicSession::class, $school]),
                'can_manage_structure' => $school->status === 'active'
                    && $user->can('manageAcademicStructure', $school),
                'can_manage_users' => $school->status === 'active'
                    && $user->can('manageUsers', $school),
                'can_manage_students' => $school->status === 'active'
                    && $user->can('viewAny', [Student::class, $school]),
            ])
            ->values();

        $organizationItems = collect([[
            'organization' => $organization,
            'can_view' => $user->can('view', $organization),
            'can_manage_schools' => $user->can('manageSchools', $organization),
            'can_manage_users' => $user->can('manageUsers', $organization),
            'can_manage_students' => $user->can('manageStudents', $organization),
        ]]);

        return view('dashboard', [
            'scopeName' => $organization->name,
            'scopeDescription' => 'Organization access is limited to authorized tenant administrators and platform administrators.',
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
