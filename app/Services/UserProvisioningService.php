<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserProvisioningService
{
    /** @param array{name: string, email: string} $attributes */
    public function create(
        Organization $organization,
        Role $role,
        array $attributes,
        ?School $school = null,
    ): User {
        if ($role->scope === 'organization' && $school !== null) {
            throw ValidationException::withMessages([
                'role' => 'An organization role cannot be assigned to a school account.',
            ]);
        }

        if ($role->scope === 'school'
            && ($school === null || (int) $school->organization_id !== (int) $organization->id)) {
            throw ValidationException::withMessages([
                'school_id' => 'Choose a school within the selected organization for this role.',
            ]);
        }

        if (! in_array($role->scope, ['organization', 'school'], true)) {
            throw ValidationException::withMessages([
                'role' => 'Platform roles cannot be assigned through tenant user provisioning.',
            ]);
        }

        $user = DB::transaction(function () use ($organization, $role, $attributes, $school): User {
            $user = User::query()->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => Str::random(64),
            ]);

            $user->organizationMemberships()->create([
                'organization_id' => $organization->id,
                'status' => 'active',
            ]);

            if ($school !== null) {
                $user->schoolMemberships()->create([
                    'organization_id' => $organization->id,
                    'school_id' => $school->id,
                    'status' => 'active',
                ]);
            }

            $user->assignRole($role, $organization, $school);

            return $user;
        });

        Password::sendResetLink(['email' => $user->email]);

        return $user;
    }
}
