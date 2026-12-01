<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'dashboard.view' => ['View dashboard', 'Open the authenticated role dashboard.'],
            'organizations.access' => ['Access organization', 'View the assigned organization.'],
            'schools.access' => ['Access school', 'View an authorized school.'],
            'users.manage' => ['Manage users', 'Create and manage users within the assigned scope.'],
            'roles.assign' => ['Assign roles', 'Assign permitted roles within the assigned scope.'],
            'academic_sessions.manage' => ['Manage academic sessions', 'Create and manage academic sessions in the assigned school scope.'],
            'schools.manage' => ['Manage schools', 'Create and manage schools within the assigned organization.'],
            'academic_structure.manage' => ['Manage academic structure', 'Manage classes, streams, and sections in the assigned school.'],
        ];

        $permissions = collect($definitions)->mapWithKeys(
            fn (array $details, string $slug): array => [
                $slug => Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $details[0], 'description' => $details[1]],
                ),
            ],
        );

        $roles = [
            'platform_super_admin' => ['Platform Super Admin', 'platform'],
            'organization_admin' => ['Organization Admin', 'organization'],
            'school_admin' => ['School Admin', 'school'],
            'office_manager' => ['Office Manager', 'school'],
            'teacher' => ['Teacher', 'school'],
            'parent' => ['Parent', 'organization'],
            'student' => ['Student', 'school'],
        ];

        $permissionsByRole = [
            'platform_super_admin' => array_keys($definitions),
            'organization_admin' => [
                'dashboard.view', 'organizations.access', 'schools.access', 'users.manage', 'roles.assign',
                'academic_sessions.manage', 'schools.manage', 'academic_structure.manage',
            ],
            'school_admin' => [
                'dashboard.view', 'schools.access', 'users.manage', 'roles.assign', 'academic_sessions.manage',
                'academic_structure.manage',
            ],
            'office_manager' => ['dashboard.view', 'schools.access'],
            'teacher' => ['dashboard.view', 'schools.access'],
            'parent' => ['dashboard.view'],
            'student' => ['dashboard.view', 'schools.access'],
        ];

        foreach ($roles as $slug => [$name, $scope]) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'scope' => $scope],
            );

            $role->permissions()->sync(
                collect($permissionsByRole[$slug])->map(
                    fn (string $permission): int => $permissions[$permission]->id,
                )->all(),
            );
        }
    }
}
