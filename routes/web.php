<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationDashboardController;
use App\Http\Controllers\SchoolDashboardController;
use App\Http\Controllers\UserProvisioningController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->can('view-dashboard')
        ->name('dashboard');

    Route::get('/organizations/{organization}/dashboard', OrganizationDashboardController::class)
        ->can('view', 'organization')
        ->name('organizations.dashboard');

    Route::get('/schools/{school}/dashboard', SchoolDashboardController::class)
        ->can('view', 'school')
        ->name('schools.dashboard');

    Route::get('/schools/{school}/academic-sessions', [AcademicSessionController::class, 'index'])
        ->name('schools.academic-sessions.index');
    Route::get('/schools/{school}/academic-sessions/create', [AcademicSessionController::class, 'create'])
        ->name('schools.academic-sessions.create');
    Route::post('/schools/{school}/academic-sessions', [AcademicSessionController::class, 'store'])
        ->name('schools.academic-sessions.store');
    Route::get('/schools/{school}/academic-sessions/{academic_session}', [AcademicSessionController::class, 'show'])
        ->scopeBindings()
        ->name('schools.academic-sessions.show');
    Route::get('/schools/{school}/academic-sessions/{academic_session}/edit', [AcademicSessionController::class, 'edit'])
        ->scopeBindings()
        ->name('schools.academic-sessions.edit');
    Route::put('/schools/{school}/academic-sessions/{academic_session}', [AcademicSessionController::class, 'update'])
        ->scopeBindings()
        ->name('schools.academic-sessions.update');
    Route::patch('/schools/{school}/academic-sessions/{academic_session}/status', [AcademicSessionController::class, 'updateStatus'])
        ->scopeBindings()
        ->name('schools.academic-sessions.status');

    Route::post('/organizations/{organization}/users', [UserProvisioningController::class, 'storeForOrganization'])
        ->can('manageUsers', 'organization')
        ->name('organizations.users.store');

    Route::post('/schools/{school}/users', [UserProvisioningController::class, 'storeForSchool'])
        ->can('manageUsers', 'school')
        ->name('schools.users.store');
});
