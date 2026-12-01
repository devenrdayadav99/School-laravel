<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['organization_id', 'school_id', 'name', 'display_order', 'is_active'])]
class AcademicClass extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'display_order' => 'integer'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function streams(): BelongsToMany
    {
        return $this->belongsToMany(AcademicStream::class, 'academic_class_streams')
            ->withPivot(['organization_id', 'school_id'])->withTimestamps();
    }

    public function sections(): HasMany
    {
        return $this->hasMany(AcademicSection::class);
    }

    public function studentAcademicRecords(): HasMany
    {
        return $this->hasMany(StudentAcademicRecord::class);
    }
}
