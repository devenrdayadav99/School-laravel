<?php

namespace App\Policies;

use App\Models\School;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user, School $school): bool
    {
        return $this->mayManage($user, $school);
    }

    public function create(User $user, School $school): bool
    {
        return $this->mayManage($user, $school);
    }

    public function view(User $user, Student $student): bool
    {
        return $this->mayManage($user, $student->school)
            && (int) $student->organization_id === (int) $student->school->organization_id;
    }

    public function update(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    public function manageAcademicRecord(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    public function manageStatus(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    public function manageNumberSettings(User $user, School $school): bool
    {
        return $this->mayManage($user, $school);
    }

    private function mayManage(User $user, School $school): bool
    {
        $organization = $school->organization;

        return $school->status === 'active'
            && $organization !== null
            && $user->hasPermission('students.manage', $organization, $school);
    }
}
