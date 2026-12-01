<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\School;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SchoolManagementController extends Controller
{
    public function index(Request $request, Organization $organization): View
    {
        Gate::authorize('manageSchools', $organization);
        $query = $organization->schools()->orderBy('name');
        if ($term = trim((string) $request->query('q', ''))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%')->orWhere('city', 'like', '%'.$term.'%'));
        }
        $schools = $query->paginate(15)->withQueryString();

        return view('schools.index', compact('organization', 'schools'));
    }

    public function create(Organization $organization): View
    {
        Gate::authorize('manageSchools', $organization);
        $school = new School(['status' => 'active']);

        return view('schools.form', compact('organization', 'school'));
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('manageSchools', $organization);
        $data = $this->validatedSchool($request, $organization);
        $school = new School($data);
        $school->organization_id = $organization->id;
        $school->slug = $this->uniqueSlug($organization, $data['name']);
        $school->save();

        return redirect()->route('organizations.schools.index', $organization)->with('status', 'School created.');
    }

    public function edit(Organization $organization, int $school): View
    {
        Gate::authorize('manageSchools', $organization);
        $school = $organization->schools()->findOrFail($school);

        return view('schools.form', compact('organization', 'school'));
    }

    public function update(Request $request, Organization $organization, int $school): RedirectResponse
    {
        Gate::authorize('manageSchools', $organization);
        $school = $organization->schools()->findOrFail($school);
        $school->fill($this->validatedSchool($request, $organization, $school));
        $school->save();

        return redirect()->route('organizations.schools.index', $organization)->with('status', 'School details updated.');
    }

    public function updateStatus(Request $request, Organization $organization, int $school): RedirectResponse
    {
        Gate::authorize('manageSchools', $organization);
        $school = $organization->schools()->findOrFail($school);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);
        $school->status = $data['status'];
        $school->save();

        return back()->with('status', 'School status updated.');
    }

    private function validatedSchool(Request $request, Organization $organization, ?School $school = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('schools', 'name')->where('organization_id', $organization->id)->ignore($school?->id)],
            'code' => ['required', 'string', 'max:40', Rule::unique('schools', 'code')->where('organization_id', $organization->id)->ignore($school?->id)],
            'type' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
    }

    private function uniqueSlug(Organization $organization, string $name): string
    {
        $base = Str::slug($name) ?: 'school';
        $slug = $base;
        $number = 2;

        while ($organization->schools()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number++;
        }

        return $slug;
    }
}
