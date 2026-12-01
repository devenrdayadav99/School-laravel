<?php

namespace App\Http\Requests;

use App\Models\AcademicSection;
use App\Models\AcademicStream;
use App\Models\School;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $school = $this->route('school');

        return $school instanceof School
            && $this->user()?->can('create', [Student::class, $school]);
    }

    public function rules(): array
    {
        /** @var School $school */
        $school = $this->route('school');

        return [
            'scholar_number' => [
                'nullable', 'string', 'max:40',
                Rule::unique('students', 'scholar_number')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['female', 'male', 'other'])],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_mobile' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'admission_date' => ['required', 'date'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'category' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'academic_session_id' => [
                'required', 'integer',
                Rule::exists('academic_sessions', 'id')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id),
            ],
            'academic_class_id' => [
                'required', 'integer',
                Rule::exists('academic_classes', 'id')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id)
                    ->where('is_active', true),
            ],
            'academic_stream_id' => [
                'nullable', 'integer',
                Rule::exists('academic_streams', 'id')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id)
                    ->where('is_active', true),
            ],
            'academic_section_id' => [
                'required', 'integer',
                Rule::exists('academic_sections', 'id')
                    ->where('organization_id', $school->organization_id)
                    ->where('school_id', $school->id)
                    ->where('is_active', true),
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny([
                'academic_session_id', 'academic_class_id', 'academic_stream_id', 'academic_section_id',
            ])) {
                return;
            }

            /** @var School $school */
            $school = $this->route('school');
            $section = AcademicSection::query()
                ->where('organization_id', $school->organization_id)
                ->where('school_id', $school->id)
                ->find($this->integer('academic_section_id'));

            if (! $section
                || (int) $section->academic_session_id !== $this->integer('academic_session_id')
                || (int) $section->academic_class_id !== $this->integer('academic_class_id')) {
                $validator->errors()->add('academic_section_id', 'Choose a section from the selected session and class.');

                return;
            }

            $streamId = $this->integer('academic_stream_id') ?: null;
            if (($streamId === null && $section->academic_stream_id !== null)
                || ($streamId !== null && (int) $section->academic_stream_id !== $streamId)) {
                $validator->errors()->add('academic_stream_id', 'The selected stream must match the selected section.');

                return;
            }

            if ($streamId !== null && ! AcademicStream::query()
                ->where('organization_id', $school->organization_id)
                ->where('school_id', $school->id)
                ->whereKey($streamId)
                ->whereHas('classes', fn ($query) => $query->whereKey($this->integer('academic_class_id')))
                ->exists()) {
                $validator->errors()->add('academic_stream_id', 'The selected stream is not applicable to this class.');
            }
        }];
    }
}
