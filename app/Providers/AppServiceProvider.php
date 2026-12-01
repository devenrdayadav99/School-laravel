<?php

namespace App\Providers;

use App\Models\AcademicSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Policies\AcademicSessionPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\SchoolPolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(AcademicSession::class, AcademicSessionPolicy::class);
        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(School::class, SchoolPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::define('view-dashboard', fn (User $user): bool => $user->canViewDashboard());
    }
}
