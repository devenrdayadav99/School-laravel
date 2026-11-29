<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'scopeName' => 'Your account',
            'scopeDescription' => 'Your dashboard access follows your assigned roles and memberships.',
            'roles' => $request->user()->assignedRoleNames(),
        ]);
    }
}
