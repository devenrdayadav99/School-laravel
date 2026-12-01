<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicStream;
use App\Models\School;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicStructureController extends Controller
{
    public function index(School $school): View
    {
        $this->authorizeSchool($school);
        $school->loadCount(['academicClasses', 'academicStreams', 'academicSections']);
        $sessions = $school->academicSessions()->with('activeAssignment')->orderByDesc('start_date')->get();

        return view('academic-structure.index', compact('school', 'sessions'));
    }

    public function classes(School $school, Request $request): View
    {
        $this->authorizeSchool($school);
        $query = $school->academicClasses()->withCount('sections')->orderBy('display_order')->orderBy('name');
        if ($term = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', '%'.$term.'%');
        }
        $classes = $query->paginate(30)->withQueryString();
        $class = $request->integer('edit') ? $school->academicClasses()->findOrFail($request->integer('edit')) : new AcademicClass(['is_active' => true]);

        return view('academic-structure.classes', compact('school', 'classes', 'class'));
    }

    public function storeClass(Request $request, School $school): RedirectResponse
    {
        $this->authorizeSchool($school);
        $class = new AcademicClass($this->classData($request, $school));
        $this->scope($class, $school);
        $class->save();

        return back()->with('status', 'Class added.');
    }

    public function updateClass(Request $request, School $school, int $academicClass): RedirectResponse
    {
        $this->authorizeSchool($school);
        $class = $school->academicClasses()->findOrFail($academicClass);
        $class->fill($this->classData($request, $school, $class));
        $class->save();

        return redirect()->route('schools.academic-structure.classes', $school)->with('status', 'Class updated.');
    }

    public function classStatus(Request $request, School $school, int $academicClass): RedirectResponse
    {
        $this->authorizeSchool($school);
        $class = $school->academicClasses()->findOrFail($academicClass);
        $class->is_active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $class->save();

        return back()->with('status', 'Class status updated.');
    }

    public function streams(School $school, Request $request): View
    {
        $this->authorizeSchool($school);
        $streams = $school->academicStreams()->with('classes')->orderBy('name')->paginate(25);
        $classes = $school->academicClasses()->orderBy('display_order')->orderBy('name')->get();
        $stream = $request->integer('edit') ? $school->academicStreams()->with('classes')->findOrFail($request->integer('edit')) : new AcademicStream(['is_active' => true]);

        return view('academic-structure.streams', compact('school', 'streams', 'classes', 'stream'));
    }

    public function storeStream(Request $request, School $school): RedirectResponse
    {
        $this->authorizeSchool($school);
        $data = $this->streamData($request, $school);
        $classIds = $data['class_ids'];
        unset($data['class_ids']);
        $stream = new AcademicStream($data);
        $this->scope($stream, $school);
        DB::transaction(function () use ($stream, $classIds, $school): void {
            $stream->save();
            $this->syncStreamClasses($stream, $classIds, $school);
        });

        return back()->with('status', 'Stream added.');
    }

    public function updateStream(Request $request, School $school, int $academicStream): RedirectResponse
    {
        $this->authorizeSchool($school);
        $stream = $school->academicStreams()->findOrFail($academicStream);
        $data = $this->streamData($request, $school, $stream);
        $classIds = $data['class_ids'];
        unset($data['class_ids']);
        $stream->fill($data);
        DB::transaction(function () use ($stream, $classIds, $school): void {
            $stream->save();
            $this->syncStreamClasses($stream, $classIds, $school);
        });

        return redirect()->route('schools.academic-structure.streams', $school)->with('status', 'Stream updated.');
    }

    public function streamStatus(Request $request, School $school, int $academicStream): RedirectResponse
    {
        $this->authorizeSchool($school);
        $stream = $school->academicStreams()->findOrFail($academicStream);
        $stream->is_active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $stream->save();

        return back()->with('status', 'Stream status updated.');
    }

    public function sections(School $school, Request $request): View
    {
        $this->authorizeSchool($school);
        $sections = $school->academicSections()->with(['academicSession', 'academicClass', 'academicStream'])->latest('id')->paginate(25);
        $sessions = $school->academicSessions()->orderByDesc('start_date')->get();
        $classes = $school->academicClasses()->where('is_active', true)->orderBy('display_order')->get();
        $streams = $school->academicStreams()->where('is_active', true)->orderBy('name')->get();
        $section = $request->integer('edit') ? $school->academicSections()->findOrFail($request->integer('edit')) : new AcademicSection(['is_active' => true]);

        return view('academic-structure.sections', compact('school', 'sections', 'sessions', 'classes', 'streams', 'section'));
    }

    public function storeSection(Request $request, School $school): RedirectResponse
    {
        $this->authorizeSchool($school);
        $data = $this->sectionData($request, $school);
        $section = new AcademicSection($data);
        $this->scope($section, $school);
        $section->save();

        return back()->with('status', 'Section added.');
    }

    public function updateSection(Request $request, School $school, int $academicSection): RedirectResponse
    {
        $this->authorizeSchool($school);
        $section = $school->academicSections()->findOrFail($academicSection);
        $section->fill($this->sectionData($request, $school, $section));
        $section->save();

        return redirect()->route('schools.academic-structure.sections', $school)->with('status', 'Section updated.');
    }

    public function sectionStatus(Request $request, School $school, int $academicSection): RedirectResponse
    {
        $this->authorizeSchool($school);
        $section = $school->academicSections()->findOrFail($academicSection);
        $section->is_active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $section->save();

        return back()->with('status', 'Section status updated.');
    }

    private function classData(Request $request, School $school, ?AcademicClass $class = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_classes', 'name')->where('organization_id', $school->organization_id)->where('school_id', $school->id)->ignore($class?->id)],
            'display_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function streamData(Request $request, School $school, ?AcademicStream $stream = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('academic_streams', 'name')->where('organization_id', $school->organization_id)->where('school_id', $school->id)->ignore($stream?->id)],
            'is_active' => ['required', 'boolean'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', Rule::exists('academic_classes', 'id')->where('organization_id', $school->organization_id)->where('school_id', $school->id)],
        ]);
        $data['class_ids'] = $data['class_ids'] ?? [];

        return $data;
    }

    private function sectionData(Request $request, School $school, ?AcademicSection $section = null): array
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')->where('organization_id', $school->organization_id)->where('school_id', $school->id)],
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('organization_id', $school->organization_id)->where('school_id', $school->id)],
            'academic_stream_id' => ['nullable', 'integer', Rule::exists('academic_streams', 'id')->where('organization_id', $school->organization_id)->where('school_id', $school->id)],
            'name' => ['required', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (! empty($data['academic_stream_id']) && ! DB::table('academic_class_streams')
            ->where('organization_id', $school->organization_id)->where('school_id', $school->id)
            ->where('academic_class_id', $data['academic_class_id'])->where('academic_stream_id', $data['academic_stream_id'])->exists()) {
            throw ValidationException::withMessages(['academic_stream_id' => 'The selected stream is not applicable to this class.']);
        }

        $data['academic_stream_id'] = $data['academic_stream_id'] ?: null;
        $data['stream_scope'] = $data['academic_stream_id'] ? 's'.$data['academic_stream_id'] : 'none';
        $unique = Rule::unique('academic_sections', 'name')
            ->where('organization_id', $school->organization_id)->where('school_id', $school->id)
            ->where('academic_session_id', $data['academic_session_id'])->where('academic_class_id', $data['academic_class_id'])
            ->where('stream_scope', $data['stream_scope'])->ignore($section?->id);
        validator($data, ['name' => [$unique]])->validate();

        return $data;
    }

    private function syncStreamClasses(AcademicStream $stream, array $classIds, School $school): void
    {
        $classIds = array_values(array_unique(array_map('intval', $classIds)));
        $current = DB::table('academic_class_streams')->where('organization_id', $school->organization_id)
            ->where('school_id', $school->id)->where('academic_stream_id', $stream->id)
            ->pluck('academic_class_id')->map(fn ($id): int => (int) $id)->all();
        $removed = array_values(array_diff($current, $classIds));
        if ($removed !== [] && DB::table('academic_sections')->where('organization_id', $school->organization_id)
            ->where('school_id', $school->id)->where('academic_stream_id', $stream->id)
            ->whereIn('academic_class_id', $removed)->exists()) {
            throw ValidationException::withMessages(['class_ids' => 'A stream cannot be removed from a class that already has sections.']);
        }
        if ($removed !== []) {
            DB::table('academic_class_streams')->where('organization_id', $school->organization_id)
                ->where('school_id', $school->id)->where('academic_stream_id', $stream->id)
                ->whereIn('academic_class_id', $removed)->delete();
        }
        foreach (array_diff($classIds, $current) as $classId) {
            DB::table('academic_class_streams')->insert([
                'organization_id' => $school->organization_id, 'school_id' => $school->id,
                'academic_class_id' => $classId, 'academic_stream_id' => $stream->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function authorizeSchool(School $school): void
    {
        Gate::authorize('manageAcademicStructure', $school);
    }

    private function scope(Model $model, School $school): void
    {
        $model->organization_id = $school->organization_id;
        $model->school_id = $school->id;
    }
}
