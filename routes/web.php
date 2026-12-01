<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\AcademicStructureController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationDashboardController;
use App\Http\Controllers\SchoolDashboardController;
use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserProvisioningController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->can('view-dashboard')
        ->name('dashboard');

    Route::get('/organizations/{organization}/dashboard', OrganizationDashboardController::class)
        ->can('view', 'organization')
        ->name('organizations.dashboard');

    Route::get('/organizations/{organization}/students', [StudentController::class, 'indexForOrganization'])
        ->can('manageStudents', 'organization')->name('organizations.students.index');

    Route::get('/organizations/{organization}/schools', [SchoolManagementController::class, 'index'])
        ->can('manageSchools', 'organization')->name('organizations.schools.index');
    Route::get('/organizations/{organization}/schools/create', [SchoolManagementController::class, 'create'])
        ->can('manageSchools', 'organization')->name('organizations.schools.create');
    Route::post('/organizations/{organization}/schools', [SchoolManagementController::class, 'store'])
        ->can('manageSchools', 'organization')->name('organizations.schools.store');
    Route::get('/organizations/{organization}/schools/{school}/edit', [SchoolManagementController::class, 'edit'])
        ->can('manageSchools', 'organization')->name('organizations.schools.edit');
    Route::put('/organizations/{organization}/schools/{school}', [SchoolManagementController::class, 'update'])
        ->can('manageSchools', 'organization')->name('organizations.schools.update');
    Route::patch('/organizations/{organization}/schools/{school}/status', [SchoolManagementController::class, 'updateStatus'])
        ->can('manageSchools', 'organization')->name('organizations.schools.status');

    Route::get('/schools/{school}/dashboard', SchoolDashboardController::class)
        ->can('view', 'school')
        ->name('schools.dashboard');

    Route::get('/schools/{school}/students', [StudentController::class, 'indexForSchool'])
        ->name('schools.students.index');
    Route::get('/schools/{school}/students/create', [StudentController::class, 'create'])
        ->name('schools.students.create');
    Route::post('/schools/{school}/students', [StudentController::class, 'store'])
        ->name('schools.students.store');
    Route::get('/schools/{school}/student-number-settings', [StudentController::class, 'numberSettings'])
        ->name('schools.students.number-settings');
    Route::put('/schools/{school}/student-number-settings', [StudentController::class, 'updateNumberSettings'])
        ->name('schools.students.number-settings.update');
    Route::get('/schools/{school}/students/{student}/photo', [StudentController::class, 'photo'])
        ->scopeBindings()->name('schools.students.photo');
    Route::get('/schools/{school}/students/{student}/edit', [StudentController::class, 'edit'])
        ->scopeBindings()->name('schools.students.edit');
    Route::put('/schools/{school}/students/{student}', [StudentController::class, 'update'])
        ->scopeBindings()->name('schools.students.update');
    Route::post('/schools/{school}/students/{student}/academic-records', [StudentController::class, 'storeAcademicRecord'])
        ->scopeBindings()->name('schools.students.academic-records.store');
    Route::patch('/schools/{school}/students/{student}/status', [StudentController::class, 'updateStatus'])
        ->scopeBindings()->name('schools.students.status');
    Route::get('/schools/{school}/students/{student}', [StudentController::class, 'show'])
        ->scopeBindings()->name('schools.students.show');

    Route::get('/schools/{school}/academic-structure', [AcademicStructureController::class, 'index'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.index');
    Route::get('/schools/{school}/academic-structure/classes', [AcademicStructureController::class, 'classes'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.classes');
    Route::post('/schools/{school}/academic-structure/classes', [AcademicStructureController::class, 'storeClass'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.classes.store');
    Route::put('/schools/{school}/academic-structure/classes/{academicClass}', [AcademicStructureController::class, 'updateClass'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.classes.update');
    Route::patch('/schools/{school}/academic-structure/classes/{academicClass}/status', [AcademicStructureController::class, 'classStatus'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.classes.status');
    Route::get('/schools/{school}/academic-structure/streams', [AcademicStructureController::class, 'streams'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.streams');
    Route::post('/schools/{school}/academic-structure/streams', [AcademicStructureController::class, 'storeStream'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.streams.store');
    Route::put('/schools/{school}/academic-structure/streams/{academicStream}', [AcademicStructureController::class, 'updateStream'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.streams.update');
    Route::patch('/schools/{school}/academic-structure/streams/{academicStream}/status', [AcademicStructureController::class, 'streamStatus'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.streams.status');
    Route::get('/schools/{school}/academic-structure/sections', [AcademicStructureController::class, 'sections'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.sections');
    Route::post('/schools/{school}/academic-structure/sections', [AcademicStructureController::class, 'storeSection'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.sections.store');
    Route::put('/schools/{school}/academic-structure/sections/{academicSection}', [AcademicStructureController::class, 'updateSection'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.sections.update');
    Route::patch('/schools/{school}/academic-structure/sections/{academicSection}/status', [AcademicStructureController::class, 'sectionStatus'])
        ->can('manageAcademicStructure', 'school')->name('schools.academic-structure.sections.status');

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
