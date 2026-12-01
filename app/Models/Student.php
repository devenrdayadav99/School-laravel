<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'scholar_number', 'name', 'date_of_birth', 'gender', 'father_name', 'mother_name',
    'guardian_name', 'guardian_mobile', 'address', 'admission_date', 'previous_school',
    'photo_path', 'category', 'religion', 'status',
])]
class Student extends Model
{
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'admission_date' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(StudentAcademicRecord::class)->latest('start_date')->latest('id');
    }

    public function currentAcademicRecord(): HasOne
    {
        return $this->hasOne(StudentAcademicRecord::class, 'student_id')
            ->whereNotNull('active_student_id');
    }
}
