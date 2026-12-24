<?php

namespace App\Providers;

use App\Models\Assignment;
use App\Models\ClassRoom;
use App\Models\Material;
use App\Models\Submission;
use App\Policies\AssignmentPolicy;
use App\Policies\ClassRoomPolicy;
use App\Policies\MaterialPolicy;
use App\Policies\SubmissionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(ClassRoom::class, ClassRoomPolicy::class);
        Gate::policy(Material::class, MaterialPolicy::class);
        Gate::policy(Assignment::class, AssignmentPolicy::class);
        Gate::policy(Submission::class, SubmissionPolicy::class);

        RateLimiter::for('auth-attempts', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip() . '|' . strtolower((string) $request->input('login', $request->input('email', ''))));
        });
    }
}
