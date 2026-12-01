<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentScholarNumberGenerator
{
    public function generate(School $school, string $admissionDate): string
    {
        $prefix = Str::upper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) $school->code) ?? '', 0, 12)) ?: 'SCH';
        $now = now();

        DB::table('school_student_number_settings')->insertOrIgnore([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'prefix' => $prefix,
            'number_format' => '{prefix}-{year}-{number}',
            'next_number' => 1,
            'padding' => 4,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $settings = $school->studentNumberSettings()->lockForUpdate()->firstOrFail();
        $number = max(1, $settings->next_number);
        $year = date('Y', strtotime($admissionDate));

        do {
            $formatted = str_replace(
                ['{prefix}', '{year}', '{number}'],
                [$settings->prefix, $year, str_pad((string) $number, $settings->padding, '0', STR_PAD_LEFT)],
                $settings->number_format,
            );

            if (strlen($formatted) > 40 || trim($formatted) === '') {
                throw ValidationException::withMessages([
                    'scholar_number' => 'The school scholar-number format must produce a value of 40 characters or fewer.',
                ]);
            }

            $number++;
        } while (Student::query()
            ->where('organization_id', $school->organization_id)
            ->where('school_id', $school->id)
            ->where('scholar_number', $formatted)
            ->exists());

        $settings->next_number = $number;
        $settings->save();

        return $formatted;
    }
}
