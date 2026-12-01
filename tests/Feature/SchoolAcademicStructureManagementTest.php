<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicStream;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\SchoolManagementAccessSeeder;
use Database\Seeders\StudentAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolAcademicStructureManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        $this->seed(StudentAccessSeeder::class);
    }

    public function test_organization_admin_can_manage_schools_and_existing_school_ids_are_preserved(): void
    {
        $organization = $this->organization('Society');
        $first = $this->school($organization, 'North School', 'NORTH');
        $second = $this->school($organization, 'Middle School', 'MIDDLE');
        $third = $this->school($organization, 'Children School', 'CHILD');
        $ids = [$first->id, $second->id, $third->id];
        $admin = $this->organizationAdmin($organization);

        $this->actingAs($admin)->get(route('organizations.schools.index', $organization))
            ->assertOk()->assertSee('North School')->assertSee('Middle School')->assertSee('Children School');
        $this->actingAs($admin)->get(route('organizations.schools.create', $organization))->assertOk();
        $this->actingAs($admin)->get(route('organizations.schools.edit', [$organization, $first->id]))->assertOk();

        $this->actingAs($admin)->post(route('organizations.schools.store', $organization), [
            'name' => 'East School', 'code' => 'EAST', 'type' => 'Secondary', 'city' => 'Town',
        ])->assertRedirect(route('organizations.schools.index', $organization));

        $this->actingAs($admin)->put(route('organizations.schools.update', [$organization, $first->id]), [
            'name' => 'North School Updated', 'code' => 'NORTH', 'type' => 'Higher Secondary',
            'address' => 'Main Road', 'city' => 'City', 'state' => 'State', 'phone' => '123456', 'email' => 'north@example.test',
        ])->assertRedirect(route('organizations.schools.index', $organization));

        $this->assertSame($ids, School::query()->whereIn('id', $ids)->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('schools', ['id' => $first->id, 'name' => 'North School Updated', 'code' => 'NORTH']);
        $this->assertDatabaseCount('schools', 4);
    }

    public function test_school_codes_are_unique_within_an_organization_and_not_across_tenants(): void
    {
        $organization = $this->organization('Code One');
        $otherOrganization = $this->organization('Code Two');
        $this->school($organization, 'Existing Campus', 'CAMPUS');
        $admin = $this->organizationAdmin($organization);
        $url = route('organizations.schools.store', $organization);

        $this->actingAs($admin)->from($url)->post($url, ['name' => 'Duplicate', 'code' => 'CAMPUS'])
            ->assertSessionHasErrors('code');

        $otherAdmin = $this->organizationAdmin($otherOrganization);
        $this->actingAs($otherAdmin)->post(route('organizations.schools.store', $otherOrganization), [
            'name' => 'Other Campus', 'code' => 'CAMPUS',
        ])->assertRedirect();
        $this->assertDatabaseCount('schools', 2);
    }

    public function test_school_admin_can_manage_only_the_assigned_school_academic_structure(): void
    {
        $organization = $this->organization('School Admin Tenant');
        $school = $this->school($organization, 'Assigned Campus', 'ASSIGNED');
        $otherSchool = $this->school($organization, 'Other Campus', 'OTHER');
        $admin = $this->schoolAdmin($organization, $school);

        $this->actingAs($admin)->get(route('schools.academic-structure.index', $school))->assertOk();
        $this->actingAs($admin)->get(route('schools.academic-structure.classes', $school))->assertOk();
        $this->actingAs($admin)->get(route('schools.academic-structure.streams', $school))->assertOk();
        $this->actingAs($admin)->get(route('schools.academic-structure.sections', $school))->assertOk();
        $this->actingAs($admin)->post(route('schools.academic-structure.classes.store', $school), [
            'name' => 'Nursery', 'display_order' => 1, 'is_active' => 1,
        ])->assertRedirect();
        $this->actingAs($admin)->get(route('schools.academic-structure.classes', $otherSchool))->assertForbidden();

        $teacher = $this->schoolUser($organization, $school, 'teacher');
        $this->actingAs($teacher)->get(route('schools.academic-structure.index', $school))->assertForbidden();
    }

    public function test_stream_applicability_and_section_session_class_links_are_enforced(): void
    {
        $organization = $this->organization('Structure Tenant');
        $school = $this->school($organization, 'Structure Campus', 'STRUCTURE');
        $admin = $this->platformAdmin();
        $class11 = $school->academicClasses()->create([
            'organization_id' => $organization->id, 'name' => 'Class 11', 'display_order' => 11, 'is_active' => true,
        ]);
        $class10 = $school->academicClasses()->create([
            'organization_id' => $organization->id, 'name' => 'Class 10', 'display_order' => 10, 'is_active' => true,
        ]);
        $this->actingAs($admin)->post(route('schools.academic-structure.streams.store', $school), [
            'name' => 'Science', 'is_active' => 1, 'class_ids' => [$class11->id],
        ])->assertRedirect();

        $stream = AcademicStream::query()->where('school_id', $school->id)->firstOrFail();
        $session = $this->createAcademicSession($organization, $school, '2026-27');
        $sectionUrl = route('schools.academic-structure.sections.store', $school);
        $sectionData = [
            'academic_session_id' => $session->id, 'academic_class_id' => $class11->id,
            'academic_stream_id' => $stream->id, 'name' => 'A', 'is_active' => 1,
        ];

        $this->actingAs($admin)->post($sectionUrl, $sectionData)->assertRedirect();
        $this->assertDatabaseHas('academic_sections', [
            'organization_id' => $organization->id, 'school_id' => $school->id,
            'academic_session_id' => $session->id, 'academic_class_id' => $class11->id,
            'academic_stream_id' => $stream->id, 'stream_scope' => 's'.$stream->id, 'name' => 'A',
        ]);
        $this->actingAs($admin)->from($sectionUrl)->post($sectionUrl, $sectionData)->assertSessionHasErrors('name');
        $this->actingAs($admin)->from($sectionUrl)->post($sectionUrl, array_merge($sectionData, [
            'academic_class_id' => $class10->id, 'name' => 'B',
        ]))->assertSessionHasErrors('academic_stream_id');

        $otherOrganization = $this->organization('Another Tenant');
        $otherSchool = $this->school($otherOrganization, 'Other Structure Campus', 'OTHER-STRUCTURE');
        $otherSession = $this->createAcademicSession($otherOrganization, $otherSchool, 'Other Year');
        $this->actingAs($admin)->from($sectionUrl)->post($sectionUrl, array_merge($sectionData, [
            'academic_session_id' => $otherSession->id, 'name' => 'B',
        ]))->assertSessionHasErrors('academic_session_id');
        $this->assertDatabaseCount('academic_sections', 1);
    }

    public function test_school_deactivation_is_non_destructive(): void
    {
        $organization = $this->organization('Status Tenant');
        $school = $this->school($organization, 'Status Campus', 'STATUS');
        $admin = $this->organizationAdmin($organization);

        $this->actingAs($admin)->patch(route('organizations.schools.status', [$organization, $school->id]), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertDatabaseHas('schools', ['id' => $school->id, 'status' => 'inactive']);
        $this->assertDatabaseCount('schools', 1);
    }

    public function test_inactive_school_blocks_direct_school_and_academic_routes_until_reactivated(): void
    {
        $organization = $this->organization('School Access Tenant');
        $school = $this->school($organization, 'Access Campus', 'ACCESS');
        $organizationAdmin = $this->organizationAdmin($organization);
        $schoolAdmin = $this->schoolAdmin($organization, $school);
        $platformAdmin = $this->platformAdmin();
        $existingClass = $school->academicClasses()->create([
            'organization_id' => $organization->id, 'name' => 'Preserved Class', 'display_order' => 1, 'is_active' => true,
        ]);

        $this->actingAs($schoolAdmin)->get(route('schools.dashboard', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.classes', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.streams', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.sections', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-sessions.index', $school))->assertOk();

        $statusUrl = route('organizations.schools.status', [$organization, $school->id]);
        $this->actingAs($organizationAdmin)->patch($statusUrl, ['status' => 'inactive'])->assertRedirect();

        $this->actingAs($schoolAdmin)->get(route('schools.dashboard', $school))->assertForbidden();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.classes', $school))->assertForbidden();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.streams', $school))->assertForbidden();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.sections', $school))->assertForbidden();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-sessions.index', $school))->assertForbidden();
        $this->actingAs($schoolAdmin)->post(route('schools.academic-structure.classes.store', $school), [
            'name' => 'Class 1', 'display_order' => 1, 'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($schoolAdmin)->post(route('schools.academic-structure.streams.store', $school), [
            'name' => 'Science', 'is_active' => 1, 'class_ids' => [$existingClass->id],
        ])->assertForbidden();
        $this->actingAs($schoolAdmin)->post(route('schools.academic-structure.sections.store', $school), [
            'academic_session_id' => 1, 'academic_class_id' => $existingClass->id, 'name' => 'A', 'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($schoolAdmin)->post(route('schools.academic-sessions.store', $school), [
            'name' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31',
        ])->assertForbidden();
        $this->assertDatabaseHas('academic_classes', ['id' => $existingClass->id, 'school_id' => $school->id]);

        $this->actingAs($platformAdmin)->get(route('schools.dashboard', $school))->assertOk();
        $this->actingAs($platformAdmin)->get(route('organizations.schools.index', $organization))->assertOk();
        $this->actingAs($platformAdmin)->patch($statusUrl, ['status' => 'active'])->assertRedirect();

        $this->actingAs($schoolAdmin)->get(route('schools.dashboard', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.classes', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.streams', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-structure.sections', $school))->assertOk();
        $this->actingAs($schoolAdmin)->get(route('schools.academic-sessions.index', $school))->assertOk();
    }

    public function test_school_management_access_seeder_adds_missing_grants_without_replacing_existing_permissions(): void
    {
        $permissions = Permission::query()->whereIn('slug', ['schools.manage', 'academic_structure.manage'])->get();
        foreach (Role::query()->get() as $role) {
            $role->permissions()->detach($permissions->modelKeys());
        }
        Permission::query()->whereIn('slug', ['schools.manage', 'academic_structure.manage'])->delete();

        $existingPermission = Permission::query()->create([
            'slug' => 'legacy.custom', 'name' => 'Legacy custom access', 'description' => 'Existing unrelated grant.',
        ]);
        $roles = Role::query()->get()->keyBy('slug');
        $roles['platform_super_admin']->permissions()->syncWithoutDetaching([$existingPermission->id]);
        $roles['teacher']->permissions()->syncWithoutDetaching([$existingPermission->id]);
        $existingUser = User::factory()->create();
        $existingUser->assignRole($roles['platform_super_admin']);
        $existingAssignments = $roles->mapWithKeys(fn (Role $role): array => [
            $role->slug => $role->permissions()->pluck('permissions.slug')->sort()->values()->all(),
        ]);

        $this->seed(SchoolManagementAccessSeeder::class);
        $this->seed(SchoolManagementAccessSeeder::class);

        $schoolsManage = Permission::query()->where('slug', 'schools.manage')->firstOrFail();
        $structureManage = Permission::query()->where('slug', 'academic_structure.manage')->firstOrFail();
        $this->assertSame(1, Permission::query()->where('slug', 'schools.manage')->count());
        $this->assertSame(1, Permission::query()->where('slug', 'academic_structure.manage')->count());

        foreach (['platform_super_admin', 'organization_admin'] as $roleSlug) {
            $this->assertTrue($roles[$roleSlug]->permissions()->whereKey($schoolsManage->id)->exists());
        }
        foreach (['platform_super_admin', 'organization_admin', 'school_admin'] as $roleSlug) {
            $this->assertTrue($roles[$roleSlug]->permissions()->whereKey($structureManage->id)->exists());
        }
        foreach (['office_manager', 'teacher', 'parent', 'student'] as $roleSlug) {
            $this->assertFalse($roles[$roleSlug]->permissions()->whereIn('permissions.id', [$schoolsManage->id, $structureManage->id])->exists());
        }

        foreach ($existingAssignments as $roleSlug => $slugs) {
            $currentSlugs = $roles[$roleSlug]->permissions()->pluck('permissions.slug')->all();
            $this->assertEmpty(array_diff($slugs, $currentSlugs));
        }
        $this->assertTrue($existingUser->platformRoles()->where('roles.slug', 'platform_super_admin')->exists());
    }

    public function test_platform_super_admin_dashboard_links_to_all_existing_management_routes(): void
    {
        $organization = $this->organization('Dashboard Organization');
        $school = $this->school($organization, 'Dashboard Academy', 'DASH');
        $admin = $this->platformAdmin();

        $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('Organizations')
            ->assertSee('Schools / Academies')
            ->assertSee('Academic Sessions')
            ->assertSee('Classes')
            ->assertSee('Streams')
            ->assertSee('Sections')
            ->assertSee('Users & Roles')
            ->assertSee('Add School')
            ->assertSee('Manage Sessions')
            ->assertSee('Manage Classes')
            ->assertSee('Manage Streams')
            ->assertSee('Manage Sections')
            ->assertSee('Students');

        $response->assertSee(route('organizations.dashboard', $organization), false)
            ->assertSee(route('organizations.schools.index', $organization), false)
            ->assertSee(route('organizations.schools.create', $organization), false)
            ->assertSee(route('schools.dashboard', $school), false)
            ->assertSee(route('schools.academic-sessions.index', $school), false)
            ->assertSee(route('schools.academic-structure.classes', $school), false)
            ->assertSee(route('schools.academic-structure.streams', $school), false)
            ->assertSee(route('schools.academic-structure.sections', $school), false)
            ->assertSee(route('schools.students.index', $school), false)
            ->assertSee(route('organizations.users.store', $organization), false)
            ->assertSee(route('schools.users.store', $school), false);
    }

    public function test_dashboard_only_shows_school_tools_authorized_for_the_current_role(): void
    {
        $organization = $this->organization('Dashboard Tenant');
        $school = $this->school($organization, 'Teacher Campus', 'TEACH');
        $otherOrganization = $this->organization('Private Tenant');
        $otherSchool = $this->school($otherOrganization, 'Private Campus', 'PRIVATE');
        $teacher = $this->schoolUser($organization, $school, 'teacher');

        $this->actingAs($teacher)->get(route('dashboard'))->assertOk()
            ->assertSee('Teacher Campus')
            ->assertDontSee('Private Tenant')
            ->assertDontSee('Private Campus')
            ->assertDontSee('Academic Sessions')
            ->assertDontSee('Manage Classes')
            ->assertDontSee('Users & Roles')
            ->assertDontSee(route('schools.academic-structure.classes', $otherSchool), false);
    }

    public function test_default_classes_and_streams_seed_idempotently(): void
    {
        $organization = $this->organization('Catalog Tenant');
        $school = $this->school($organization, 'Catalog Campus', 'CATALOG');

        $this->seed(AcademicStructureSeeder::class);
        $this->seed(AcademicStructureSeeder::class);

        $this->assertDatabaseCount('academic_classes', 15);
        $this->assertDatabaseCount('academic_streams', 3);
        $this->assertDatabaseCount('academic_class_streams', 6);
        $this->assertDatabaseHas('academic_classes', ['school_id' => $school->id, 'name' => 'Nursery', 'display_order' => 1]);
        $this->assertDatabaseHas('academic_classes', ['school_id' => $school->id, 'name' => 'Class 12', 'display_order' => 15]);
    }

    private function organization(string $label): Organization
    {
        return Organization::query()->create(['name' => $label, 'slug' => strtolower(str_replace(' ', '-', $label)), 'status' => 'active']);
    }

    private function school(Organization $organization, string $name, string $code): School
    {
        return $organization->schools()->create(['name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name)), 'code' => $code, 'status' => 'active']);
    }

    private function createAcademicSession(Organization $organization, School $school, string $name): AcademicSession
    {
        $session = new AcademicSession(['name' => $name, 'start_date' => '2026-04-01', 'end_date' => '2027-03-31']);
        $session->organization_id = $organization->id;
        $session->school_id = $school->id;
        $session->save();

        return $session;
    }

    private function platformAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::query()->where('slug', 'platform_super_admin')->firstOrFail());

        return $admin;
    }

    private function organizationAdmin(Organization $organization): User
    {
        return $this->schoolUser($organization, null, 'organization_admin');
    }

    private function schoolAdmin(Organization $organization, School $school): User
    {
        return $this->schoolUser($organization, $school, 'school_admin');
    }

    private function schoolUser(Organization $organization, ?School $school, string $roleSlug): User
    {
        $user = User::factory()->create();
        $user->organizationMemberships()->create(['organization_id' => $organization->id, 'status' => 'active']);
        if ($school) {
            $user->schoolMemberships()->create(['organization_id' => $organization->id, 'school_id' => $school->id, 'status' => 'active']);
        }
        $user->assignRole(Role::query()->where('slug', $roleSlug)->firstOrFail(), $organization, $school);

        return $user;
    }
}
