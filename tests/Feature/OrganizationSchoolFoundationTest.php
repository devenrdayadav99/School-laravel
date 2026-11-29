<?php

namespace Tests\Feature;

use App\Models\Organization;
use Database\Seeders\OrganizationSchoolSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationSchoolFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_schools_belong_to_the_same_organization(): void
    {
        $this->seed(OrganizationSchoolSeeder::class);

        $organization = Organization::query()
            ->where('slug', 'sn-education-society')
            ->with('schools')
            ->firstOrFail();

        $this->assertSame('S.N. Education Society', $organization->name);
        $this->assertSame(3, $organization->schools->count());
        $this->assertEqualsCanonicalizing([
            'Shri Sai Nath Higher Secondary School',
            'Shri Sai Nath Middle School',
            'Small Children Middle School',
        ], $organization->schools->pluck('name')->all());
        $this->assertTrue($organization->schools->every(
            fn ($school) => $school->organization_id === $organization->id,
        ));
        $this->assertNotNull($organization->settings);
        $this->assertTrue($organization->schools->every(
            fn ($school) => $school->settings()->exists(),
        ));
    }

    public function test_school_settings_cannot_reference_a_school_through_another_organization(): void
    {
        $this->seed(OrganizationSchoolSeeder::class);

        $school = Organization::query()
            ->where('slug', 'sn-education-society')
            ->firstOrFail()
            ->schools()
            ->firstOrFail();

        $otherOrganization = Organization::query()->create([
            'name' => 'Other Customer',
            'slug' => 'other-customer',
        ]);

        $this->expectException(QueryException::class);

        $school->settings()->create([
            'organization_id' => $otherOrganization->id,
        ]);
    }
}
