<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function view(User $user, School $school): bool
    {
        return $user->canAccessSchool($school);
    }

    public function manageUsers(User $user, School $school): bool
    {
        $organization = $school->organization;

        return $organization !== null
            && $user->hasPermission('users.manage', $organization, $school);
    }
}
