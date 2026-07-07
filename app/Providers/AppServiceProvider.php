<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\Project;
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
        Gate::define('access-project', function (Employee $employee, ?Project $project = null) {
            if (!$project) {
                return true;
            }

            if (in_array($employee->role, ['admin', 'manager'])) {
                return true;
            }

            return $project->tasks()->where('employee_id', $employee->id)->exists();
        });
    }
}
