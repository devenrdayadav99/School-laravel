<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class StudentAccessSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'students.manage'],
            [
                'name' => 'Manage students',
                'description' => 'Admit and manage students within an authorized organization and school.',
            ],
        );

        foreach (['platform_super_admin', 'organization_admin', 'school_admin'] as $roleSlug) {
            Role::query()->where('slug', $roleSlug)->firstOrFail()
                ->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }
}
