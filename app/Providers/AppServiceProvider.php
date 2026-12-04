<?php

namespace App\Providers;

use App\Models\WorkoutLog;
use App\Policies\WorkoutLogPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use App\Models\WorkoutPlan;
use App\Policies\WorkoutPlanPolicy;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::policy(WorkoutLog::class, WorkoutLogPolicy::class);
        Gate::policy(WorkoutPlan::class, WorkoutPlanPolicy::class);
    }
}