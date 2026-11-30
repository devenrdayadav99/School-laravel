<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicSessionActivationLog;
use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicSessionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessControlSeeder::class);
    }

    public function test_school_admin_can_create_and_edit_a_configurably_named_session(): void
    {
        [$organization, $school] = $this->makeTenant('Create');
        $admin = $this->makeSchoolAdmin($organization, $school);

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.create', $school))
            ->assertOk()
            ->assertSee('Session name');

        $response = $this->actingAs($admin)->post(
            route('schools.academic-sessions.store', $school),
            [
                'name' => 'Term One / 2026 intake',
                'start_date' => '2026-04-01',
                'end_date' => '2026-12-20',
            ],
        );

        $academicSession = AcademicSession::query()->firstOrFail();
        $response->assertRedirect(route('schools.academic-sessions.show', [$school, $academicSession]));
        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.show', [$school, $academicSession]))
            ->assertOk()
            ->assertSee('Term One / 2026 intake');
        $this->assertSame('Term One / 2026 intake', $academicSession->name);
        $this->assertSame((int) $organization->id, (int) $academicSession->organization_id);
        $this->assertSame((int) $school->id, (int) $academicSession->school_id);

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.edit', [$school, $academicSession]))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('schools.academic-sessions.update', [$school, $academicSession]), [
                'name' => 'Semester A 2026',
                'start_date' => '2026-04-02',
                'end_date' => '2026-12-21',
            ])
            ->assertRedirect(route('schools.academic-sessions.show', [$school, $academicSession]));

        $this->assertDatabaseHas('academic_sessions', [
            'id' => $academicSession->id,
            'name' => 'Semester A 2026',
            'start_date' => '2026-04-02 00:00:00',
            'end_date' => '2026-12-21 00:00:00',
        ]);
    }

    public function test_session_dates_must_be_in_order_and_names_are_unique_per_school(): void
    {
        [$organization, $school] = $this->makeTenant('Validation');
        $admin = $this->makeOrganizationAdmin($organization);
        $sessionUrl = route('schools.academic-sessions.store', $school);

        $this->actingAs($admin)->from($sessionUrl)->post($sessionUrl, [
            'name' => 'Flexible label',
            'start_date' => '2026-12-01',
            'end_date' => '2026-11-30',
        ])->assertSessionHasErrors('end_date');

        $this->createSession($organization, $school, 'Flexible label');

        $this->actingAs($admin)->from($sessionUrl)->post($sessionUrl, [
            'name' => 'Flexible label',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
        ])->assertSessionHasErrors('name');

        $otherSchool = $organization->schools()->create([
            'name' => 'Second Validation Campus',
            'slug' => 'second-validation-campus',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('schools.academic-sessions.store', $otherSchool), [
            'name' => 'Flexible label',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
        ])->assertRedirect();

        $this->assertDatabaseCount('academic_sessions', 2);
    }

    public function test_only_one_session_per_school_is_active_and_each_change_is_audited(): void
    {
        [$organization, $school] = $this->makeTenant('Active');
        $otherSchool = $organization->schools()->create([
            'name' => 'Second Active Campus',
            'slug' => 'second-active-campus',
            'status' => 'active',
        ]);
        $admin = $this->makeOrganizationAdmin($organization);
        $first = $this->createSession($organization, $school, 'Initial cycle');
        $second = $this->createSession($organization, $school, 'Next cycle');
        $otherSchoolSession = $this->createSession($organization, $otherSchool, 'Other campus cycle');

        $this->actingAs($admin)->patch($this->statusUrl($school, $first), ['is_active' => 1])->assertRedirect();
        $this->actingAs($admin)->patch($this->statusUrl($school, $second), ['is_active' => 1])->assertRedirect();
        $this->actingAs($admin)->patch($this->statusUrl($otherSchool, $otherSchoolSession), ['is_active' => 1])->assertRedirect();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertTrue($otherSchoolSession->fresh()->is_active);
        $this->assertDatabaseCount('school_active_academic_sessions', 2);
        $this->assertDatabaseHas('school_active_academic_sessions', [
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'academic_session_id' => $second->id,
        ]);

        $logs = AcademicSessionActivationLog::query()->orderBy('id')->get();
        $this->assertSame([
            AcademicSessionActivationLog::ACTION_ACTIVATED,
            AcademicSessionActivationLog::ACTION_DEACTIVATED,
            AcademicSessionActivationLog::ACTION_ACTIVATED,
            AcademicSessionActivationLog::ACTION_ACTIVATED,
        ], $logs->pluck('action')->all());
        $this->assertSame((int) $admin->id, (int) $logs[1]->user_id);
        $this->assertSame((int) $school->id, (int) $logs[1]->school_id);
        $this->assertSame((int) $first->id, (int) $logs[1]->academic_session_id);
        $this->assertNotNull($logs[1]->occurred_at);

        $this->actingAs($admin)->patch($this->statusUrl($school, $second), ['is_active' => 0])->assertRedirect();

        $this->assertFalse($second->fresh()->is_active);
        $this->assertTrue($this->sessionExists($first));
        $this->assertTrue($this->sessionExists($second));
        $this->assertDatabaseHas('school_active_academic_sessions', [
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'academic_session_id' => null,
        ]);
        $this->assertDatabaseHas('academic_session_activation_logs', [
            'user_id' => $admin->id,
            'school_id' => $school->id,
            'academic_session_id' => $second->id,
            'action' => AcademicSessionActivationLog::ACTION_DEACTIVATED,
        ]);
    }

    public function test_organization_admin_can_manage_schools_only_in_their_organization(): void
    {
        [$organization, $school] = $this->makeTenant('OrgAllowed');
        [, $otherSchool] = $this->makeTenant('OrgDenied');
        $admin = $this->makeOrganizationAdmin($organization);

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.index', $school))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.index', $otherSchool))
            ->assertForbidden();
    }

    public function test_platform_super_admin_can_manage_sessions_across_organizations(): void
    {
        [$organization, $school] = $this->makeTenant('Platform');
        $admin = User::factory()->create();
        $admin->assignRole(Role::query()->where('slug', 'platform_super_admin')->firstOrFail());

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.index', $school))
            ->assertOk();

        $this->actingAs($admin)->post(route('schools.academic-sessions.store', $school), [
            'name' => 'Platform-created school session',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ])->assertRedirect();

        $this->assertDatabaseHas('academic_sessions', [
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'name' => 'Platform-created school session',
        ]);
    }

    public function test_users_without_session_permission_are_denied(): void
    {
        [$organization, $school] = $this->makeTenant('Denied');
        $teacher = User::factory()->create();
        $teacher->organizationMemberships()->create([
            'organization_id' => $organization->id,
            'status' => 'active',
        ]);
        $teacher->schoolMemberships()->create([
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $teacher->assignRole(Role::query()->where('slug', 'teacher')->firstOrFail(), $organization, $school);

        $this->actingAs($teacher)
            ->get(route('schools.academic-sessions.index', $school))
            ->assertForbidden();
    }

    public function test_nested_session_binding_blocks_cross_school_url_tampering(): void
    {
        [$organization, $assignedSchool] = $this->makeTenant('BoundOne');
        [, $otherSchool] = $this->makeTenant('BoundTwo');
        $sameOrganizationSchool = $organization->schools()->create([
            'name' => 'Unassigned sibling school',
            'slug' => 'unassigned-sibling-school',
            'status' => 'active',
        ]);
        $admin = $this->makeSchoolAdmin($organization, $assignedSchool);
        $otherSession = $this->createSession(
            $otherSchool->organization,
            $otherSchool,
            'Private session',
        );

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.show', [$assignedSchool, $otherSession]))
            ->assertNotFound();

        $siblingSession = $this->createSession($organization, $sameOrganizationSchool, 'Sibling private session');

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.show', [$assignedSchool, $siblingSession]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('schools.academic-sessions.index', $sameOrganizationSchool))
            ->assertForbidden();
    }

    public function test_submitted_school_and_organization_ids_cannot_change_session_scope(): void
    {
        [$organization, $school] = $this->makeTenant('FormScope');
        [$otherOrganization, $otherSchool] = $this->makeTenant('FormOther');
        $admin = $this->makeSchoolAdmin($organization, $school);

        $this->actingAs($admin)->post(route('schools.academic-sessions.store', $school), [
            'name' => 'Scoped by route',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'organization_id' => $otherOrganization->id,
            'school_id' => $otherSchool->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('academic_sessions', [
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'name' => 'Scoped by route',
        ]);
        $this->assertDatabaseMissing('academic_sessions', [
            'organization_id' => $otherOrganization->id,
            'school_id' => $otherSchool->id,
            'name' => 'Scoped by route',
        ]);
    }

    public function test_database_rejects_sessions_linked_to_a_school_in_another_organization(): void
    {
        [$organization] = $this->makeTenant('DatabaseOne');
        [, $otherSchool] = $this->makeTenant('DatabaseTwo');

        $this->expectException(QueryException::class);

        AcademicSession::query()->forceCreate([
            'organization_id' => $organization->id,
            'school_id' => $otherSchool->id,
            'name' => 'Invalid cross-tenant session',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
    }

    private function makeTenant(string $suffix): array
    {
        $organization = Organization::query()->create([
            'name' => "Organization {$suffix}",
            'slug' => 'organization-'.strtolower($suffix),
            'status' => 'active',
        ]);

        $school = $organization->schools()->create([
            'name' => "School {$suffix}",
            'slug' => 'school-'.strtolower($suffix),
            'status' => 'active',
        ]);

        return [$organization, $school];
    }

    private function makeOrganizationAdmin(Organization $organization): User
    {
        $admin = User::factory()->create();
        $admin->organizationMemberships()->create([
            'organization_id' => $organization->id,
            'status' => 'active',
        ]);
        $admin->assignRole(Role::query()->where('slug', 'organization_admin')->firstOrFail(), $organization);

        return $admin;
    }

    private function makeSchoolAdmin(Organization $organization, School $school): User
    {
        $admin = User::factory()->create();
        $admin->organizationMemberships()->create([
            'organization_id' => $organization->id,
            'status' => 'active',
        ]);
        $admin->schoolMemberships()->create([
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'status' => 'active',
        ]);
        $admin->assignRole(Role::query()->where('slug', 'school_admin')->firstOrFail(), $organization, $school);

        return $admin;
    }

    private function createSession(Organization $organization, School $school, string $name): AcademicSession
    {
        $academicSession = new AcademicSession;
        $academicSession->organization_id = $organization->id;
        $academicSession->school_id = $school->id;
        $academicSession->fill([
            'name' => $name,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $academicSession->save();

        return $academicSession;
    }

    private function statusUrl(School $school, AcademicSession $academicSession): string
    {
        return route('schools.academic-sessions.status', [$school, $academicSession]);
    }

    private function sessionExists(AcademicSession $academicSession): bool
    {
        return AcademicSession::query()->whereKey($academicSession->id)->exists();
    }
}
