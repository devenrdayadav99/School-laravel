<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AcademicSessionActivationLog;
use App\Models\School;
use App\Models\SchoolActiveAcademicSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class AcademicSessionActivationService
{
    public function setActive(
        User $actor,
        School $school,
        AcademicSession $academicSession,
        bool $active,
    ): void {
        if ((int) $academicSession->organization_id !== (int) $school->organization_id
            || (int) $academicSession->school_id !== (int) $school->id) {
            throw new AuthorizationException('The session does not belong to this school.');
        }

        DB::transaction(function () use ($actor, $school, $academicSession, $active): void {
            School::query()
                ->whereKey($school->id)
                ->where('organization_id', $school->organization_id)
                ->lockForUpdate()
                ->firstOrFail();

            $assignment = SchoolActiveAcademicSession::query()
                ->where('organization_id', $school->organization_id)
                ->where('school_id', $school->id)
                ->lockForUpdate()
                ->first();

            $currentSessionId = $assignment?->academic_session_id;

            if ($active && (int) $currentSessionId === (int) $academicSession->id) {
                return;
            }

            if (! $active && (int) $currentSessionId !== (int) $academicSession->id) {
                return;
            }

            if ($active && $currentSessionId !== null) {
                $previousSession = AcademicSession::query()->findOrFail($currentSessionId);
                $this->record($actor, $school, $previousSession, AcademicSessionActivationLog::ACTION_DEACTIVATED);
            }

            $assignment ??= new SchoolActiveAcademicSession;
            $assignment->organization_id = $school->organization_id;
            $assignment->school_id = $school->id;
            $assignment->academic_session_id = $active ? $academicSession->id : null;
            $assignment->save();

            $this->record(
                $actor,
                $school,
                $academicSession,
                $active
                    ? AcademicSessionActivationLog::ACTION_ACTIVATED
                    : AcademicSessionActivationLog::ACTION_DEACTIVATED,
            );
        }, attempts: 3);
    }

    private function record(
        User $actor,
        School $school,
        AcademicSession $academicSession,
        string $action,
    ): void {
        AcademicSessionActivationLog::query()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'academic_session_id' => $academicSession->id,
            'user_id' => $actor->id,
            'action' => $action,
            'occurred_at' => now(),
        ]);
    }
}
