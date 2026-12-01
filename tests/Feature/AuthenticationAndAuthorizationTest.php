<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use DomainException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessControlSeeder::class);
    }

    public function test_login_logout_and_registration_disabled(): void
    {
        $password = Str::random(24);
        $user = User::factory()->create([
            'email' => 'staff@example.test',
            'password' => $password,
        ]);
        $user->assignRole(Role::where('slug', 'platform_super_admin')->firstOrFail());

        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();

        $sessionIdBeforeLogin = $this->app['session']->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionIdBeforeLogin, $this->app['session']->getId());
        $this->get('/dashboard')->assertOk();

        $sessionIdBeforeLogout = $this->app['session']->getId();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, $this->app['session']->getId());
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_password_reset_uses_laravel_password_broker(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);
        $newPassword = Str::random(24);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
    }

    public function test_role_permissions_and_scopes_are_enforced(): void
    {
        [$organization, $school] = $this->makeTenant('One');
        $user = User::factory()->create();
        $this->addOrganizationMembership($user, $organization);
        $this->addSchoolMembership($user, $organization, $school);

        $user->assignRole(Role::where('slug', 'teacher')->firstOrFail(), $organization, $school);

        $this->assertTrue($user->hasPermission('dashboard.view', $organization, $school));
        $this->assertTrue($user->canAccessSchool($school));
        $this->assertFalse($user->canAccessOrganization($organization));
        $this->assertSame(['Teacher'], $user->assignedRoleNames()->all());
    }

    public function test_all_requested_roles_have_separate_scopes_and_permissions(): void
    {
        $expectedScopes = [
            'platform_super_admin' => 'platform',
            'organization_admin' => 'organization',
            'school_admin' => 'school',
            'office_manager' => 'school',
            'teacher' => 'school',
            'parent' => 'organization',
            'student' => 'school',
        ];

        foreach ($expectedScopes as $slug => $scope) {
            $this->assertSame($scope, Role::where('slug', $slug)->value('scope'));
        }

        $this->assertFalse(Role::where('slug', 'parent')->firstOrFail()
            ->permissions()->where('slug', 'schools.access')->exists());
        $this->assertFalse(Role::where('slug', 'teacher')->firstOrFail()
            ->permissions()->where('slug', 'users.manage')->exists());
    }

    public function test_organization_admin_is_limited_to_its_own_organization(): void
    {
        [$organization, $school] = $this->makeTenant('One');
        [$otherOrganization] = $this->makeTenant('Two');

        $admin = User::factory()->create();
        $this->addOrganizationMembership($admin, $organization);
        $admin->assignRole(Role::where('slug', 'organization_admin')->firstOrFail(), $organization);

        $this->actingAs($admin)
            ->get(route('organizations.dashboard', $organization))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('organizations.dashboard', $otherOrganization))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('schools.dashboard', $school))
            ->assertOk();
    }

    public function test_school_admin_cannot_access_another_school_or_tenant_by_changing_ids(): void
    {
        [$organization, $assignedSchool] = $this->makeTenant('One');
        [, $otherSchool] = $this->makeTenant('Two');
        $sameTenantSchool = $organization->schools()->create([
            'name' => 'Second Campus One',
            'slug' => 'second-campus-one',
            'status' => 'active',
        ]);

        $admin = User::factory()->create();
        $this->addOrganizationMembership($admin, $organization);
        $this->addSchoolMembership($admin, $organization, $assignedSchool);
        $admin->assignRole(Role::where('slug', 'school_admin')->firstOrFail(), $organization, $assignedSchool);

        $this->actingAs($admin)
            ->get(route('schools.dashboard', $assignedSchool))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('schools.dashboard', $sameTenantSchool))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('schools.dashboard', $otherSchool))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('schools.users.store', $otherSchool), [
                'name' => 'Unauthorized Teacher',
                'email' => 'unauthorized@example.test',
                'role' => 'teacher',
            ])
            ->assertForbidden();
    }

    public function test_platform_super_admin_can_access_all_organizations_and_schools(): void
    {
        [$organization, $school] = $this->makeTenant('One');
        [$otherOrganization, $otherSchool] = $this->makeTenant('Two');

        $admin = User::factory()->create();
        $admin->assignRole(Role::where('slug', 'platform_super_admin')->firstOrFail());

        $this->actingAs($admin)->get(route('organizations.dashboard', $organization))->assertOk();
        $this->actingAs($admin)->get(route('organizations.dashboard', $otherOrganization))->assertOk();
        $this->actingAs($admin)->get(route('schools.dashboard', $school))->assertOk();
        $this->actingAs($admin)->get(route('schools.dashboard', $otherSchool))->assertOk();
    }

    public function test_inactive_memberships_do_not_authorize_scoped_roles(): void
    {
        [$organization, $school] = $this->makeTenant('Inactive');
        $user = User::factory()->create();
        $this->addOrganizationMembership($user, $organization);
        $this->addSchoolMembership($user, $organization, $school);
        $user->assignRole(Role::where('slug', 'school_admin')->firstOrFail(), $organization, $school);

        $user->schoolMemberships()->update(['status' => 'suspended']);

        $this->actingAs($user)
            ->get(route('schools.dashboard', $school))
            ->assertForbidden();
    }

    public function test_school_role_cannot_be_assigned_without_the_matching_membership(): void
    {
        [$organization, $school] = $this->makeTenant('Scope');
        $user = User::factory()->create();

        $this->expectException(DomainException::class);

        $user->assignRole(Role::where('slug', 'teacher')->firstOrFail(), $organization, $school);
    }

    public function test_teacher_cannot_provision_users(): void
    {
        [$organization, $school] = $this->makeTenant('NoProvision');
        $otherSchool = $organization->schools()->create([
            'name' => 'Other Campus',
            'slug' => 'other-campus',
            'status' => 'active',
        ]);
        $teacher = User::factory()->create();
        $this->addOrganizationMembership($teacher, $organization);
        $this->addSchoolMembership($teacher, $organization, $school);
        $teacher->assignRole(Role::where('slug', 'teacher')->firstOrFail(), $organization, $school);

        $this->actingAs($teacher)
            ->get(route('schools.dashboard', $otherSchool))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post(route('schools.users.store', $school), [
                'name' => 'Unauthorized Staff',
                'email' => 'no-provision@example.test',
                'role' => 'office_manager',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'no-provision@example.test']);
    }

    public function test_first_platform_admin_is_bootstrapped_without_a_hardcoded_password(): void
    {
        Notification::fake();

        $this->artisan('erp:bootstrap-super-admin', [
            'name' => 'Platform Admin',
            'email' => 'platform-admin@example.test',
        ])->assertSuccessful();

        $admin = User::where('email', 'platform-admin@example.test')->firstOrFail();
        $this->assertTrue($admin->hasPlatformRole('platform_super_admin'));
        $this->assertFalse(Hash::check(Str::random(32), $admin->password));
        Notification::assertSentTo($admin, ResetPassword::class);

        $this->artisan('erp:bootstrap-super-admin', [
            'name' => 'Another Admin',
            'email' => 'another-admin@example.test',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'another-admin@example.test']);
    }

    public function test_organization_admin_can_provision_a_school_user_without_setting_a_password(): void
    {
        Notification::fake();
        [$organization, $school] = $this->makeTenant('Provisioned');
        $admin = User::factory()->create();
        $this->addOrganizationMembership($admin, $organization);
        $admin->assignRole(Role::where('slug', 'organization_admin')->firstOrFail(), $organization);

        $this->actingAs($admin)
            ->post(route('organizations.users.store', $organization), [
                'name' => 'New Teacher',
                'email' => 'new-teacher@example.test',
                'role' => 'teacher',
                'school_id' => $school->id,
            ])
            ->assertRedirect();

        $teacher = User::where('email', 'new-teacher@example.test')->firstOrFail();

        $this->assertTrue($teacher->organizations()->whereKey($organization->id)->exists());
        $this->assertTrue($teacher->schools()->whereKey($school->id)->exists());
        $this->assertTrue($teacher->schoolRoles()->where('roles.slug', 'teacher')->exists());
        Notification::assertSentTo($teacher, ResetPassword::class);
    }

    public function test_membership_constraints_reject_cross_organization_school_assignments(): void
    {
        [$organization, $school] = $this->makeTenant('One');
        [$otherOrganization] = $this->makeTenant('Two');
        $user = User::factory()->create();

        $this->addOrganizationMembership($user, $otherOrganization);

        $this->expectException(QueryException::class);

        $user->schoolMemberships()->create([
            'organization_id' => $otherOrganization->id,
            'school_id' => $school->id,
            'status' => 'active',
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

    private function addOrganizationMembership(User $user, Organization $organization): void
    {
        $user->organizationMemberships()->create([
            'organization_id' => $organization->id,
            'status' => 'active',
        ]);
    }

    private function addSchoolMembership(User $user, Organization $organization, School $school): void
    {
        $user->schoolMemberships()->create([
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'status' => 'active',
        ]);
    }
}
