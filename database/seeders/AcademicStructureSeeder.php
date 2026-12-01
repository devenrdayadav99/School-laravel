<?php

namespace Database\Seeders;

use App\Models\AcademicClass;
use App\Models\AcademicStream;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $classNames = ['Nursery', 'LKG', 'UKG'];
        for ($grade = 1; $grade <= 12; $grade++) {
            $classNames[] = 'Class '.$grade;
        }

        foreach (School::query()->orderBy('id')->get() as $school) {
            $classes = collect($classNames)->values()->mapWithKeys(function (string $name, int $index) use ($school): array {
                $class = AcademicClass::query()->firstOrCreate(
                    ['organization_id' => $school->organization_id, 'school_id' => $school->id, 'name' => $name],
                    ['display_order' => $index + 1, 'is_active' => true],
                );

                return [$name => $class];
            });

            foreach (['Science', 'Commerce', 'Arts / Humanities'] as $streamName) {
                $stream = AcademicStream::query()->firstOrCreate(
                    ['organization_id' => $school->organization_id, 'school_id' => $school->id, 'name' => $streamName],
                    ['is_active' => true],
                );

                foreach (['Class 11', 'Class 12'] as $className) {
                    DB::table('academic_class_streams')->insertOrIgnore([
                        'organization_id' => $school->organization_id,
                        'school_id' => $school->id,
                        'academic_class_id' => $classes[$className]->id,
                        'academic_stream_id' => $stream->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
