<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class SchoolManagementAccessSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'schools.manage' => [
                'name' => 'Manage schools',
                'description' => 'Create and manage schools within an assigned organization.',
                'roles' => ['platform_super_admin', 'organization_admin'],
            ],
            'academic_structure.manage' => [
                'name' => 'Manage academic structure',
                'description' => 'Manage classes, streams, and sections in an assigned school.',
                'roles' => ['platform_super_admin', 'organization_admin', 'school_admin'],
            ],
        ];

        foreach ($permissions as $slug => $definition) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $definition['name'], 'description' => $definition['description']],
            );

            foreach ($definition['roles'] as $roleSlug) {
                $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
                $role->permissions()->syncWithoutDetaching([$permission->id]);
            }
        }
    }
}
