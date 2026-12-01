<?php

namespace App\Services;

use App\Models\AcademicSection;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAcademicRecordService
{
    public function createInitial(Student $student, array $assignment, User $actor): StudentAcademicRecord
    {
        $section = $this->sectionFor($student, $assignment['academic_section_id']);

        return StudentAcademicRecord::query()->create([
            'organization_id' => $student->organization_id,
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'academic_session_id' => $assignment['academic_session_id'],
            'academic_class_id' => $assignment['academic_class_id'],
            'academic_stream_id' => ($assignment['academic_stream_id'] ?? null) ?: null,
            'academic_section_id' => $section->id,
            'section_stream_scope' => $section->stream_scope,
            'active_student_id' => $student->id,
            'start_date' => $student->admission_date,
            'change_type' => 'admission',
            'created_by' => $actor->id,
        ]);
    }

    public function assign(Student $student, array $assignment, User $actor): StudentAcademicRecord
    {
        return DB::transaction(function () use ($student, $assignment, $actor): StudentAcademicRecord {
            $lockedStudent = Student::query()
                ->where('organization_id', $student->organization_id)
                ->where('school_id', $student->school_id)
                ->lockForUpdate()
                ->findOrFail($student->id);
            $effectiveDate = CarbonImmutable::parse($assignment['effective_date']);
            $current = StudentAcademicRecord::query()
                ->where('organization_id', $lockedStudent->organization_id)
                ->where('school_id', $lockedStudent->school_id)
                ->where('student_id', $lockedStudent->id)
                ->where('active_student_id', $lockedStudent->id)
                ->lockForUpdate()
                ->first();

            if ($current !== null) {
                if ($effectiveDate->lessThanOrEqualTo(CarbonImmutable::parse($current->start_date))) {
                    throw ValidationException::withMessages([
                        'effective_date' => 'The new assignment date must be after the current assignment start date.',
                    ]);
                }

                $current->active_student_id = null;
                $current->end_date = $effectiveDate->subDay()->toDateString();
                $current->save();
            }

            $section = $this->sectionFor($lockedStudent, $assignment['academic_section_id']);
            $record = StudentAcademicRecord::query()->create([
                'organization_id' => $lockedStudent->organization_id,
                'school_id' => $lockedStudent->school_id,
                'student_id' => $lockedStudent->id,
                'academic_session_id' => $assignment['academic_session_id'],
                'academic_class_id' => $assignment['academic_class_id'],
                'academic_stream_id' => ($assignment['academic_stream_id'] ?? null) ?: null,
                'academic_section_id' => $section->id,
                'section_stream_scope' => $section->stream_scope,
                'active_student_id' => $lockedStudent->id,
                'start_date' => $effectiveDate->toDateString(),
                'change_type' => $assignment['change_type'],
                'created_by' => $actor->id,
            ]);

            if (in_array($lockedStudent->status, ['transferred', 'left'], true)) {
                $lockedStudent->status = 'active';
                $lockedStudent->save();
            }

            return $record;
        });
    }

    public function closeCurrent(Student $student, string $effectiveDate): void
    {
        $current = $student->currentAcademicRecord()->lockForUpdate()->first();
        if ($current === null) {
            return;
        }

        $date = CarbonImmutable::parse($effectiveDate);
        if ($date->lessThanOrEqualTo(CarbonImmutable::parse($current->start_date))) {
            throw ValidationException::withMessages([
                'effective_date' => 'The end date must be after the current assignment start date.',
            ]);
        }

        $current->active_student_id = null;
        $current->end_date = $date->subDay()->toDateString();
        $current->save();
    }

    private function sectionFor(Student $student, int $sectionId): AcademicSection
    {
        return AcademicSection::query()
            ->where('organization_id', $student->organization_id)
            ->where('school_id', $student->school_id)
            ->findOrFail($sectionId);
    }
}
