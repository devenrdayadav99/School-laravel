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
}
