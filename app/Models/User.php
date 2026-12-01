<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function schoolMemberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_memberships')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function schools(): BelongsToMany
    {
        return $this->belongsToMany(School::class, 'school_memberships')
            ->withPivot(['organization_id', 'status'])
            ->withTimestamps();
    }

    public function platformRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'platform_role_assignments')
            ->withTimestamps()
            ->where('roles.scope', 'platform');
    }

    public function organizationRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'organization_role_assignments')
            ->withPivot('organization_id')
            ->withTimestamps()
            ->where('roles.scope', 'organization');
    }

    public function schoolRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'school_role_assignments')
            ->withPivot(['organization_id', 'school_id'])
            ->withTimestamps()
            ->where('roles.scope', 'school');
    }

    public function hasPlatformRole(string $roleSlug): bool
    {
        return $this->platformRoles()->where('roles.slug', $roleSlug)->exists();
    }

    public function hasPermission(
        string $permissionSlug,
        ?Organization $organization = null,
        ?School $school = null,
    ): bool {
        if ($this->platformRoles()->whereHas(
            'permissions',
            fn ($query) => $query->where('permissions.slug', $permissionSlug),
        )->exists()) {
            return true;
        }

        if ($organization !== null
            && $this->organizationMemberships()
                ->where('organization_id', $organization->id)
                ->where('status', 'active')
                ->exists()
            && $this->organizationRoles()
                ->wherePivot('organization_id', $organization->id)
                ->whereHas('permissions', fn ($query) => $query->where('permissions.slug', $permissionSlug))
                ->exists()) {
            return true;
        }

        if ($school !== null && $organization !== null
            && (int) $school->organization_id === (int) $organization->id
            && $this->schoolMemberships()
                ->where('organization_id', $organization->id)
                ->where('school_id', $school->id)
                ->where('status', 'active')
                ->exists()
            && $this->schoolRoles()
                ->wherePivot('organization_id', $organization->id)
                ->wherePivot('school_id', $school->id)
                ->whereHas('permissions', fn ($query) => $query->where('permissions.slug', $permissionSlug))
                ->exists()) {
            return true;
        }

        return false;
    }

    public function canAccessOrganization(Organization $organization): bool
    {
        return $this->hasPermission('organizations.access', $organization);
    }

    public function canViewDashboard(): bool
    {
        if ($this->hasPermission('dashboard.view')) {
            return true;
        }

        $organizationIds = $this->organizationMemberships()
            ->where('status', 'active')
            ->pluck('organization_id');

        if ($organizationIds->isNotEmpty() && $this->organizationRoles()
            ->wherePivotIn('organization_id', $organizationIds)
            ->whereHas('permissions', fn ($query) => $query->where('permissions.slug', 'dashboard.view'))
            ->exists()) {
            return true;
        }

        $schoolIds = $this->schoolMemberships()
            ->where('status', 'active')
            ->pluck('school_id');

        return $schoolIds->isNotEmpty() && $this->schoolRoles()
            ->wherePivotIn('school_id', $schoolIds)
            ->whereHas('permissions', fn ($query) => $query->where('permissions.slug', 'dashboard.view'))
            ->exists();
    }

    public function canAccessSchool(School $school): bool
    {
        $organization = $school->organization;

        return $organization !== null
            && $this->hasPermission('schools.access', $organization, $school);
    }

    public function assignedRoleNames(): Collection
    {
        return $this->platformRoles()->pluck('roles.name')
            ->merge($this->organizationRoles()->pluck('roles.name'))
            ->merge($this->schoolRoles()->pluck('roles.name'))
            ->unique()
            ->values();
    }

    public function assignRole(
        Role $role,
        ?Organization $organization = null,
        ?School $school = null,
    ): void {
        if ($role->scope === 'platform' && $organization === null && $school === null) {
            $this->platformRoles()->syncWithoutDetaching([$role->id]);

            return;
        }

        if ($role->scope === 'organization' && $organization !== null && $school === null
            && $this->organizationMemberships()->where('organization_id', $organization->id)->where('status', 'active')->exists()) {
            $this->organizationRoles()->syncWithoutDetaching([
                $role->id => ['organization_id' => $organization->id],
            ]);

            return;
        }

        if ($role->scope === 'school' && $organization !== null && $school !== null
            && (int) $school->organization_id === (int) $organization->id
            && $this->schoolMemberships()
                ->where('organization_id', $organization->id)
                ->where('school_id', $school->id)
                ->where('status', 'active')
                ->exists()) {
            $this->schoolRoles()->syncWithoutDetaching([
                $role->id => ['organization_id' => $organization->id, 'school_id' => $school->id],
            ]);

            return;
        }

        throw new DomainException('The role scope does not match the user membership.');
    }
}
