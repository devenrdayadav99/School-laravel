<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrganizationSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::firstOrCreate(
            ['slug' => 'sn-education-society'],
            ['name' => 'S.N. Education Society', 'status' => 'active'],
        );

        $organization->settings()->firstOrCreate([]);

        $schoolNames = [
            'Shri Sai Nath Higher Secondary School',
            'Shri Sai Nath Middle School',
            'Small Children Middle School',
        ];

        foreach ($schoolNames as $name) {
            $school = $organization->schools()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'status' => 'active'],
            );

            $school->settings()->firstOrCreate(
                ['organization_id' => $organization->id],
            );
        }
    }
}
