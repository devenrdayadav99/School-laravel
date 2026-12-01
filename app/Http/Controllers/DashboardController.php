<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $hasPlatformOrganizationAccess = $user->hasPermission('organizations.access');
        $organizationIds = $user->organizationMemberships()
            ->where('status', 'active')
            ->pluck('organization_id');

        $organizations = Organization::query()
            ->when(! $hasPlatformOrganizationAccess, fn ($query) => $query->whereIn('id', $organizationIds))
            ->orderBy('name')
            ->get()
            ->filter(fn (Organization $organization): bool => $user->can('view', $organization)
                || $user->can('manageSchools', $organization)
                || $user->can('manageUsers', $organization))
            ->values();

        $schoolMembershipIds = $user->schoolMemberships()
            ->where('status', 'active')
            ->pluck('school_id');
        $organizationSchoolIds = $organizations->pluck('id');
        $schools = School::query()
            ->with('organization')
            ->when(! $hasPlatformOrganizationAccess, function ($query) use ($organizationSchoolIds, $schoolMembershipIds): void {
                $query->where(function ($schoolQuery) use ($organizationSchoolIds, $schoolMembershipIds): void {
                    $schoolQuery->whereIn('organization_id', $organizationSchoolIds)
                        ->orWhereIn('id', $schoolMembershipIds);
                });
            })
            ->orderBy('name')
            ->get()
            ->filter(fn (School $school): bool => $user->can('view', $school))
            ->values();

        $organizationItems = $organizations->map(fn (Organization $organization): array => [
            'organization' => $organization,
            'can_view' => $user->can('view', $organization),
            'can_manage_schools' => $user->can('manageSchools', $organization),
            'can_manage_users' => $user->can('manageUsers', $organization),
            'can_manage_students' => $user->can('manageStudents', $organization),
        ]);

        $schoolItems = $schools->map(fn (School $school): array => [
            'school' => $school,
            'can_manage_schools' => $user->can('manageSchools', $school->organization),
            'can_manage_sessions' => $school->status === 'active'
                && $user->can('viewAny', [AcademicSession::class, $school]),
            'can_manage_structure' => $school->status === 'active'
                && $user->can('manageAcademicStructure', $school),
            'can_manage_users' => $school->status === 'active'
                && $user->can('manageUsers', $school),
            'can_manage_students' => $school->status === 'active'
                && $user->can('viewAny', [Student::class, $school]),
        ]);

        return view('dashboard', [
            'scopeName' => 'School ERP',
            'scopeDescription' => 'Choose an organization or school to open the management tools available to your account.',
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
