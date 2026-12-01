<?php

namespace App\Http\Requests;

use App\Models\School;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StudentNumberSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $school = $this->route('school');

        return $school instanceof School && $this->user()?->can('manageNumberSettings', [Student::class, $school]);
    }

    public function rules(): array
    {
        return [
            'prefix' => ['required', 'string', 'max:16'],
            'number_format' => ['required', 'string', 'max:60'],
            'next_number' => ['required', 'integer', 'min:1'],
            'padding' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $format = (string) $this->input('number_format');
            preg_match_all('/\{([a-z_]+)\}/', $format, $matches);
            $unknownTokens = array_diff($matches[1], ['prefix', 'year', 'number']);

            if (! str_contains($format, '{number}')) {
                $validator->errors()->add('number_format', 'The format must include the {number} token.');
            }

            if ($unknownTokens !== []) {
                $validator->errors()->add('number_format', 'Use only {prefix}, {year}, and {number} tokens.');
            }
        }];
    }
}
