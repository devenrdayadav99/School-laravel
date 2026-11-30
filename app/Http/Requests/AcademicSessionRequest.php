<?php

namespace App\Http\Requests;

use App\Models\AcademicSession;
use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $school = $this->route('school');
        $session = $this->route('academic_session');
        $user = $this->user();

        if (! $user || ! $school instanceof School) {
            return false;
        }

        return $session instanceof AcademicSession
            ? $user->can('update', $session)
            : $user->can('create', [AcademicSession::class, $school]);
    }

    public function rules(): array
    {
        /** @var School $school */
        $school = $this->route('school');
        $session = $this->route('academic_session');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('academic_sessions', 'name')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id)
                    ->ignore($session instanceof AcademicSession ? $session->id : null),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }
}
