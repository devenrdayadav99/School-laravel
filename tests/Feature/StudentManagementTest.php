<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentAdmissionService;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\StudentAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessControlSeeder::class);
        $this->seed(StudentAccessSeeder::class);
    }

    public function test_student_admission_generates_school_specific_number_and_initial_academic_record(): void
    {
        [$organization, $school, $admin, $session, $class, $section] = $this->schoolSetup();

        $this->actingAs($admin)
            ->post(route('schools.students.store', $school), $this->studentPayload($session, $class, $section))
            ->assertRedirect();

        $student = Student::query()->firstOrFail();
        $this->assertSame('STUDENTCAM-2026-0001', $student->scholar_number);
        $this->assertSame($organization->id, $student->organization_id);
        $this->assertSame($school->id, $student->school_id);
        $this->assertDatabaseHas('student_academic_records', [
            'student_id' => $student->id,
            'academic_session_id' => $session->id,
            'academic_class_id' => $class->id,
            'academic_section_id' => $section->id,
            'active_student_id' => $student->id,
            'change_type' => 'admission',
        ]);
    }

    public function test_duplicate_scholar_number_is_rejected_in_same_school_but_can_be_used_in_another_school(): void
    {
        [$organization, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        $payload = array_merge($this->studentPayload($session, $class, $section), ['scholar_number' => 'MAN-22']);
        $this->actingAs($admin)->post(route('schools.students.store', $school), $payload)->assertRedirect();
        $this->from(route('schools.students.create', $school))
            ->post(route('schools.students.store', $school), $payload)
            ->assertSessionHasErrors('scholar_number');

        $secondSchool = $this->school($organization, 'Second Campus');
        [$secondSession, $secondClass, $secondSection] = $this->academicSetup($secondSchool);
        $platformAdmin = User::factory()->create();
        $platformAdmin->assignRole(Role::query()->where('slug', 'platform_super_admin')->firstOrFail());
        $this->actingAs($platformAdmin)->post(route('schools.students.store', $secondSchool), array_merge(
            $this->studentPayload($secondSession, $secondClass, $secondSection),
            ['scholar_number' => 'MAN-22'],
        ))->assertRedirect();

        $this->assertDatabaseCount('students', 2);
    }

    public function test_school_and_tenant_isolation_blocks_other_school_records_and_unauthorized_roles(): void
    {
        [, $school] = $this->schoolSetup();
        [$otherOrganization, $otherSchool, $otherAdmin, $otherSession, $otherClass, $otherSection] = $this->schoolSetup('Private Tenant', 'Private Campus');
        $student = $this->createStudent($otherSchool, $otherSession, $otherClass, $otherSection, $otherAdmin);
        $otherSchoolAdmin = $this->schoolAdmin($otherOrganization, $otherSchool);

        $this->actingAs($otherSchoolAdmin)
            ->get(route('schools.students.show', [$school, $student]))
            ->assertNotFound();
        $this->get(route('schools.students.index', $school))->assertForbidden();

        $teacher = User::factory()->create();
        $teacher->organizationMemberships()->create(['organization_id' => $otherOrganization->id, 'status' => 'active']);
        $teacher->schoolMemberships()->create(['organization_id' => $otherOrganization->id, 'school_id' => $otherSchool->id, 'status' => 'active']);
        $teacher->assignRole(Role::query()->where('slug', 'teacher')->firstOrFail(), $otherOrganization, $otherSchool);
        $this->actingAs($teacher)->get(route('schools.students.index', $otherSchool))->assertForbidden();
    }

    public function test_admission_rejects_assignment_when_section_does_not_match_selected_class_or_session(): void
    {
        [, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        $otherClass = $school->academicClasses()->create([
            'organization_id' => $school->organization_id, 'name' => 'Class 2', 'display_order' => 2, 'is_active' => true,
        ]);
        $otherSection = $this->section($school, $session, $otherClass, 'B');

        $this->actingAs($admin)
            ->from(route('schools.students.create', $school))
            ->post(route('schools.students.store', $school), $this->studentPayload($session, $class, $otherSection))
            ->assertSessionHasErrors('academic_section_id');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_student_profile_can_be_edited_without_changing_scholar_number_or_history(): void
    {
        [, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        $student = $this->createStudent($school, $session, $class, $section, $admin);

        $this->actingAs($admin)->put(route('schools.students.update', [$school, $student]), array_merge(
            $this->studentPayload($session, $class, $section),
            ['name' => 'Updated Student', 'father_name' => 'Updated Father'],
        ))->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Updated Student', 'father_name' => 'Updated Father']);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'scholar_number' => $student->scholar_number]);
        $this->assertDatabaseCount('student_academic_records', 1);
    }

    public function test_status_changes_and_transfer_retain_academic_history(): void
    {
        [, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        $student = $this->createStudent($school, $session, $class, $section, $admin);
        $this->actingAs($admin)->patch(route('schools.students.status', [$school, $student]), [
            'status' => 'left', 'effective_date' => '2026-10-01',
        ])->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'left']);
        $this->assertDatabaseHas('student_academic_records', ['student_id' => $student->id, 'active_student_id' => null, 'end_date' => '2026-09-30 00:00:00']);

        $nextSession = $this->academicSession($school, '2027-28', '2027-04-01', '2028-03-31');
        $nextClass = $school->academicClasses()->create([
            'organization_id' => $school->organization_id, 'name' => 'Class 2', 'display_order' => 2, 'is_active' => true,
        ]);
        $nextSection = $this->section($school, $nextSession, $nextClass, 'A');
        $this->post(route('schools.students.academic-records.store', [$school, $student]), [
            'academic_session_id' => $nextSession->id,
            'academic_class_id' => $nextClass->id,
            'academic_section_id' => $nextSection->id,
            'effective_date' => '2027-04-01',
            'change_type' => 'readmission',
        ])->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'active']);
        $this->assertDatabaseCount('student_academic_records', 2);
        $this->assertDatabaseHas('student_academic_records', ['student_id' => $student->id, 'academic_session_id' => $nextSession->id, 'active_student_id' => $student->id]);
    }

    public function test_student_search_filters_and_pagination_are_scoped(): void
    {
        [, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        for ($index = 1; $index <= 21; $index++) {
            $payload = $this->studentPayload($session, $class, $section);
            $payload['name'] = $index === 21 ? 'Search Target' : 'Student '.str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $payload['father_name'] = 'Parent Example';
            $payload['guardian_mobile'] = '555-0100';
            $this->actingAs($admin)->post(route('schools.students.store', $school), $payload)->assertRedirect();
        }

        $this->actingAs($admin)->get(route('schools.students.index', $school))
            ->assertOk()->assertViewHas('students', fn ($students) => $students->perPage() === 20 && $students->total() === 21);
        $this->get(route('schools.students.index', [$school, 'q' => 'Search Target']))
            ->assertOk()->assertSee('Search Target')->assertDontSee('Student 01');
        $this->get(route('schools.students.index', [$school, 'q' => '555-0100', 'status' => 'active', 'academic_session_id' => $session->id, 'academic_class_id' => $class->id, 'academic_section_id' => $section->id]))
            ->assertOk()->assertViewHas('students', fn ($students) => $students->total() === 21);
    }

    public function test_school_number_format_is_configurable_and_existing_numbers_are_unchanged(): void
    {
        [, $school, $admin, $session, $class, $section] = $this->schoolSetup();
        $this->actingAs($admin)->put(route('schools.students.number-settings.update', $school), [
            'prefix' => 'SSN', 'number_format' => '{prefix}/{year}/{number}', 'next_number' => 12, 'padding' => 3,
        ])->assertRedirect();
        $this->post(route('schools.students.store', $school), $this->studentPayload($session, $class, $section))->assertRedirect();
        $this->assertDatabaseHas('students', ['school_id' => $school->id, 'scholar_number' => 'SSN/2026/012']);
    }

    private function schoolSetup(string $organizationName = 'Student Tenant', string $schoolName = 'Student Campus'): array
    {
        $organization = Organization::query()->create([
            'name' => $organizationName,
            'slug' => strtolower(str_replace(' ', '-', $organizationName)),
            'status' => 'active',
        ]);
        $school = $this->school($organization, $schoolName);
        $admin = $this->schoolAdmin($organization, $school);
        [$session, $class, $section] = $this->academicSetup($school);

        return [$organization, $school, $admin, $session, $class, $section];
    }

    private function school(Organization $organization, string $name): School
    {
        return $organization->schools()->create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'status' => 'active',
            'code' => strtoupper(substr(str_replace(' ', '', $name), 0, 10)),
        ]);
    }

    private function schoolAdmin(Organization $organization, School $school): User
    {
        $admin = User::factory()->create();
        $admin->organizationMemberships()->create(['organization_id' => $organization->id, 'status' => 'active']);
        $admin->schoolMemberships()->create(['organization_id' => $organization->id, 'school_id' => $school->id, 'status' => 'active']);
        $admin->assignRole(Role::query()->where('slug', 'school_admin')->firstOrFail(), $organization, $school);

        return $admin;
    }

    private function academicSetup(School $school): array
    {
        $session = $this->academicSession($school, '2026-27', '2026-04-01', '2027-03-31');
        $class = $school->academicClasses()->create([
            'organization_id' => $school->organization_id, 'name' => 'Class 1', 'display_order' => 1, 'is_active' => true,
        ]);

        return [$session, $class, $this->section($school, $session, $class, 'A')];
    }

    private function academicSession(School $school, string $name, string $start, string $end): AcademicSession
    {
        $session = new AcademicSession(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
        $session->organization_id = $school->organization_id;
        $session->school_id = $school->id;
        $session->save();

        return $session;
    }

    private function section(School $school, AcademicSession $session, AcademicClass $class, string $name): AcademicSection
    {
        return $school->academicSections()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'academic_session_id' => $session->id,
            'academic_class_id' => $class->id,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function studentPayload(AcademicSession $session, AcademicClass $class, AcademicSection $section): array
    {
        return [
            'name' => 'Sample Student',
            'date_of_birth' => '2015-06-12',
            'gender' => 'female',
            'father_name' => 'Parent Example',
            'guardian_mobile' => '555-0100',
            'admission_date' => '2026-04-01',
            'academic_session_id' => $session->id,
            'academic_class_id' => $class->id,
            'academic_section_id' => $section->id,
        ];
    }

    private function createStudent(School $school, AcademicSession $session, AcademicClass $class, AcademicSection $section, User $actor): Student
    {
        $payload = $this->studentPayload($session, $class, $section);
        $payload['scholar_number'] = 'TEST-'.$school->id.'-'.Student::query()->count();

        return app(StudentAdmissionService::class)->admit($school, $payload, $actor);
    }
}
