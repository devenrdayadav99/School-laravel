<?php

namespace App\Policies;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\User;

class AcademicSessionPolicy
{
    public function viewAny(User $user, School $school): bool
    {
        return $this->mayManage($user, $school);
    }

    public function create(User $user, School $school): bool
    {
        return $this->mayManage($user, $school);
    }

    public function view(User $user, AcademicSession $academicSession): bool
    {
        return $this->mayManage($user, $academicSession->school);
    }

    public function update(User $user, AcademicSession $academicSession): bool
    {
        return $this->mayManage($user, $academicSession->school);
    }

    private function mayManage(User $user, School $school): bool
    {
        $organization = $school->organization;

        return $school->status === 'active'
            && $organization !== null
            && $user->hasPermission('academic_sessions.manage', $organization, $school);
    }
}
