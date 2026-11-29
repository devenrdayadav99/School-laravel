<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Role;
use App\Models\School;
use App\Services\UserProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserProvisioningController extends Controller
{
    public function storeForOrganization(Request $request, Organization $organization, UserProvisioningService $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::exists('roles', 'slug')->whereIn('scope', ['organization', 'school'])],
            'school_id' => [
                'nullable',
                'integer',
                Rule::exists('schools', 'id')->where('organization_id', $organization->id),
            ],
        ]);

        $role = Role::query()->where('slug', $data['role'])->firstOrFail();
        $school = isset($data['school_id']) ? School::query()->findOrFail($data['school_id']) : null;

        $provisioner->create($organization, $role, $data, $school);

        return back()->with('status', 'Account created. A password setup link has been sent.');
    }

    public function storeForSchool(Request $request, School $school, UserProvisioningService $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => [
                'required',
                Rule::in(['office_manager', 'teacher', 'student']),
            ],
        ]);

        $role = Role::query()->where('slug', $data['role'])->firstOrFail();
        $provisioner->create($school->organization, $role, $data, $school);

        return back()->with('status', 'Account created. A password setup link has been sent.');
    }
}
