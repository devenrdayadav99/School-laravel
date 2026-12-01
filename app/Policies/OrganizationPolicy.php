<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->canAccessOrganization($organization);
    }

    public function manageUsers(User $user, Organization $organization): bool
    {
        return $user->hasPermission('users.manage', $organization);
    }

    public function manageSchools(User $user, Organization $organization): bool
    {
        return $user->hasPermission('schools.manage', $organization);
    }

    public function manageStudents(User $user, Organization $organization): bool
    {
        return $user->hasPermission('students.manage', $organization);
    }
}
