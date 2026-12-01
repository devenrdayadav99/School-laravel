<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'start_date', 'end_date'])]
class AcademicSession extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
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

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(SchoolActiveAcademicSession::class);
    }

    public function activationLogs(): HasMany
    {
        return $this->hasMany(AcademicSessionActivationLog::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(AcademicSection::class);
    }

    public function studentAcademicRecords(): HasMany
    {
        return $this->hasMany(StudentAcademicRecord::class);
    }

    protected function isActive(): Attribute
    {
        return Attribute::get(fn (): bool => $this->relationLoaded('activeAssignment')
            ? $this->getRelation('activeAssignment') !== null
            : $this->activeAssignment()->exists());
    }
}
