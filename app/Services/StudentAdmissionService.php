<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAdmissionService
{
    public function __construct(
        private readonly StudentScholarNumberGenerator $numberGenerator,
        private readonly StudentAcademicRecordService $academicRecords,
    ) {}

    public function admit(School $school, array $data, User $actor, ?string $photoPath = null): Student
    {
        return DB::transaction(function () use ($school, $data, $actor, $photoPath): Student {
            $profile = Arr::only($data, [
                'name', 'date_of_birth', 'gender', 'father_name', 'mother_name', 'guardian_name',
                'guardian_mobile', 'address', 'admission_date', 'previous_school', 'category', 'religion',
            ]);
            $scholarNumber = trim((string) ($data['scholar_number'] ?? ''));
            if ($scholarNumber === '') {
                $scholarNumber = $this->numberGenerator->generate($school, $data['admission_date']);
            }

            if (Student::query()
                ->where('organization_id', $school->organization_id)
                ->where('school_id', $school->id)
                ->where('scholar_number', $scholarNumber)
                ->exists()) {
                throw ValidationException::withMessages(['scholar_number' => 'That scholar number is already used in this school.']);
            }

            $student = new Student($profile);
            $student->organization_id = $school->organization_id;
            $student->school_id = $school->id;
            $student->scholar_number = $scholarNumber;
            $student->photo_path = $photoPath;
            $student->status = 'active';
            $student->save();

            $this->academicRecords->createInitial($student, $data, $actor);

            return $student;
        });
    }
}
