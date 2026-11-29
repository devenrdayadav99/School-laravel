<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrganizationDashboardController extends Controller
{
    public function __invoke(Request $request, Organization $organization): View
    {
        return view('dashboard', [
            'scopeName' => $organization->name,
            'scopeDescription' => 'Organization access is limited to authorized tenant administrators and platform administrators.',
            'roles' => $request->user()->assignedRoleNames(),
        ]);
    }
}
