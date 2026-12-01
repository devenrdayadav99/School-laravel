<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentAcademicRecordRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\StudentNumberSettingsRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolStudentNumberSetting;
use App\Models\Student;
use App\Services\StudentAcademicRecordService;
use App\Services\StudentAdmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentController extends Controller
{
    private const STATUSES = ['active', 'inactive', 'transferred', 'left'];

    public function indexForOrganization(Request $request, Organization $organization): View
    {
        Gate::authorize('manageStudents', $organization);
        $schools = $organization->schools()
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->filter(fn (School $school): bool => $request->user()->can('viewAny', [Student::class, $school]))
            ->values();

        return $this->listing($request, $organization, $schools);
    }

    public function indexForSchool(Request $request, School $school): View
    {
        Gate::authorize('viewAny', [Student::class, $school]);

        return $this->listing($request, $school->organization, collect([$school]), $school);
    }

    public function create(School $school): View
    {
        Gate::authorize('create', [Student::class, $school]);
        $student = new Student;
        $numberSetting = $this->defaultNumberSetting($school);
        $options = $this->academicOptions($school);

        return view('students.form', compact('school', 'student', 'numberSetting', 'options'));
    }

    public function store(
        StoreStudentRequest $request,
        School $school,
        StudentAdmissionService $admission,
    ): RedirectResponse {
        $data = $request->validated();
        $photoPath = $request->file('photo')?->store('student-photos/'.$school->organization_id.'/'.$school->id, 'local');
        unset($data['photo']);

        try {
            $student = $admission->admit($school, $data, $request->user(), $photoPath);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }

        return redirect()->route('schools.students.show', [$school, $student])->with('status', 'Student admitted.');
    }

    public function show(School $school, Student $student): View
    {
        Gate::authorize('view', $student);
        $student->load([
            'school.organization',
            'currentAcademicRecord.academicSession',
            'currentAcademicRecord.academicClass',
            'currentAcademicRecord.academicStream',
            'currentAcademicRecord.academicSection',
            'academicRecords.academicSession',
            'academicRecords.academicClass',
            'academicRecords.academicStream',
            'academicRecords.academicSection',
            'academicRecords.creator',
        ]);
        $options = $this->academicOptions($school);

        return view('students.show', compact('school', 'student', 'options'));
    }

    public function edit(School $school, Student $student): View
    {
        Gate::authorize('update', $student);

        return view('students.form', [
            'school' => $school,
            'student' => $student,
            'numberSetting' => $this->defaultNumberSetting($school),
            'options' => $this->academicOptions($school),
        ]);
    }

    public function update(UpdateStudentRequest $request, School $school, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $oldPhotoPath = $student->photo_path;
        $newPhotoPath = $request->file('photo')?->store('student-photos/'.$school->organization_id.'/'.$school->id, 'local');
        unset($data['photo']);

        try {
            DB::transaction(function () use ($student, $data, $newPhotoPath): void {
                $student->fill($data);
                if ($newPhotoPath !== null) {
                    $student->photo_path = $newPhotoPath;
                }
                $student->save();
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('local')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $oldPhotoPath !== null) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        return redirect()->route('schools.students.show', [$school, $student])->with('status', 'Student details updated.');
    }

    public function storeAcademicRecord(
        StoreStudentAcademicRecordRequest $request,
        School $school,
        Student $student,
        StudentAcademicRecordService $records,
    ): RedirectResponse {
        $records->assign($student, $request->validated(), $request->user());

        return redirect()->route('schools.students.show', [$school, $student])->with('status', 'Academic placement updated. Previous records were retained.');
    }

    public function updateStatus(Request $request, School $school, Student $student, StudentAcademicRecordService $records): RedirectResponse
    {
        Gate::authorize('manageStatus', $student);
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'effective_date' => ['nullable', 'date'],
        ]);

        if ($data['status'] === 'active' && $student->currentAcademicRecord()->doesntExist()) {
            throw ValidationException::withMessages([
                'status' => 'Add a new academic placement before reactivating a transferred or left student.',
            ]);
        }

        DB::transaction(function () use ($student, $records, $data): void {
            if (in_array($data['status'], ['transferred', 'left'], true)
                && ! in_array($student->status, ['transferred', 'left'], true)) {
                $records->closeCurrent($student, $data['effective_date'] ?? now()->toDateString());
            }

            $student->status = $data['status'];
            $student->save();
        });

        return back()->with('status', 'Student status updated. Academic history was retained.');
    }

    public function photo(School $school, Student $student): StreamedResponse
    {
        Gate::authorize('view', $student);
        abort_unless($student->photo_path !== null && Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path);
    }

    public function numberSettings(School $school): View
    {
        Gate::authorize('manageNumberSettings', [Student::class, $school]);
        $setting = $this->defaultNumberSetting($school);

        return view('students.number-settings', compact('school', 'setting'));
    }

    public function updateNumberSettings(StudentNumberSettingsRequest $request, School $school): RedirectResponse
    {
        $data = $request->validated();
        $school->studentNumberSettings()->updateOrCreate(
            ['organization_id' => $school->organization_id, 'school_id' => $school->id],
            $data,
        );

        return back()->with('status', 'Scholar-number settings saved. Existing student numbers were not changed.');
    }

    private function listing(Request $request, Organization $organization, $schools, ?School $fixedSchool = null): View
    {
        $schoolIds = $schools->pluck('id')->all();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'school_id' => ['nullable', 'integer'],
            'academic_session_id' => ['nullable', 'integer'],
            'academic_class_id' => ['nullable', 'integer'],
            'academic_section_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $selectedSchool = $fixedSchool;
        if ($fixedSchool === null && ! empty($filters['school_id'])) {
            $selectedSchool = $schools->firstWhere('id', (int) $filters['school_id']);
            abort_if($selectedSchool === null, 404);
            $schoolIds = [$selectedSchool->id];
        }

        $filterChecks = [
            'academic_session_id' => [AcademicSession::class, ['organization_id' => $organization->id]],
            'academic_class_id' => [AcademicClass::class, ['organization_id' => $organization->id]],
            'academic_section_id' => [AcademicSection::class, ['organization_id' => $organization->id]],
        ];
        foreach ($filterChecks as $field => [$model, $scope]) {
            if (! empty($filters[$field]) && ! $model::query()
                ->where($scope)
                ->whereIn('school_id', $schoolIds)
                ->whereKey($filters[$field])
                ->exists()) {
                abort(404);
            }
        }

        $query = Student::query()
            ->where('organization_id', $organization->id)
            ->whereIn('school_id', $schoolIds)
            ->with([
                'school',
                'currentAcademicRecord.academicSession',
                'currentAcademicRecord.academicClass',
                'currentAcademicRecord.academicStream',
                'currentAcademicRecord.academicSection',
            ]);

        if (($term = trim((string) ($filters['q'] ?? ''))) !== '') {
            $query->where(function ($studentQuery) use ($term): void {
                $studentQuery->where('name', 'like', '%'.$term.'%')
                    ->orWhere('scholar_number', 'like', '%'.$term.'%')
                    ->orWhere('father_name', 'like', '%'.$term.'%')
                    ->orWhere('guardian_mobile', 'like', '%'.$term.'%');
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $academicFilters = Arr::only($filters, ['academic_session_id', 'academic_class_id', 'academic_section_id']);
        if (array_filter($academicFilters) !== []) {
            $query->whereHas('currentAcademicRecord', function ($recordQuery) use ($academicFilters): void {
                foreach ($academicFilters as $column => $value) {
                    if ($value) {
                        $recordQuery->where($column, $value);
                    }
                }
            });
        }

        $students = $query->orderBy('name')->paginate(20)->withQueryString();
        $optionSchoolIds = $fixedSchool !== null || $selectedSchool !== null ? [$selectedSchool?->id] : $schools->pluck('id')->all();
        $sessions = AcademicSession::query()->where('organization_id', $organization->id)->whereIn('school_id', $optionSchoolIds)->with('school')->orderByDesc('start_date')->get();
        $classes = AcademicClass::query()->where('organization_id', $organization->id)->whereIn('school_id', $optionSchoolIds)->with('school')->orderBy('display_order')->orderBy('name')->get();
        $sections = AcademicSection::query()->where('organization_id', $organization->id)->whereIn('school_id', $optionSchoolIds)->with(['academicClass', 'academicSession'])->orderBy('name')->get();

        return view('students.index', compact('organization', 'schools', 'selectedSchool', 'students', 'filters', 'sessions', 'classes', 'sections'));
    }

    private function defaultNumberSetting(School $school): SchoolStudentNumberSetting
    {
        return $school->studentNumberSettings()->first() ?? new SchoolStudentNumberSetting([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'prefix' => 'SCH',
            'number_format' => '{prefix}-{year}-{number}',
            'next_number' => 1,
            'padding' => 4,
        ]);
    }

    private function academicOptions(School $school): array
    {
        return [
            'sessions' => $school->academicSessions()->with('activeAssignment')->orderByDesc('start_date')->get(),
            'classes' => $school->academicClasses()->where('is_active', true)->orderBy('display_order')->orderBy('name')->get(),
            'streams' => $school->academicStreams()->where('is_active', true)->with('classes')->orderBy('name')->get(),
            'sections' => $school->academicSections()->where('is_active', true)->with(['academicClass', 'academicSession', 'academicStream'])->orderBy('name')->get(),
        ];
    }
}
