<?php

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

    Route::post('/organizations/{organization}/users', [UserProvisioningController::class, 'storeForOrganization'])
        ->can('manageUsers', 'organization')
        ->name('organizations.users.store');

    Route::post('/schools/{school}/users', [UserProvisioningController::class, 'storeForSchool'])
        ->can('manageUsers', 'school')
        ->name('schools.users.store');
});
