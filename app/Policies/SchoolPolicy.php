<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function view(User $user, School $school): bool
    {
        if ($school->status !== 'active') {
            $organization = $school->organization;

            return $user->hasPlatformRole('platform_super_admin')
                && $organization !== null
                && $user->hasPermission('schools.access', $organization, $school);
        }

        return $user->canAccessSchool($school);
    }

    public function manageUsers(User $user, School $school): bool
    {
        $organization = $school->organization;

        return $organization !== null
            && $user->hasPermission('users.manage', $organization, $school);
    }

    public function manageAcademicStructure(User $user, School $school): bool
    {
        $organization = $school->organization;

        return $school->status === 'active'
            && $organization !== null
            && $user->hasPermission('academic_structure.manage', $organization, $school);
    }
}
