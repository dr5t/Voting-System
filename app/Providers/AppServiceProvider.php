<?php

namespace App\Providers;

use App\Models\Candidate;
use App\Models\Election;
use App\Policies\CandidatePolicy;
use App\Policies\ElectionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Gate::policy(Election::class, ElectionPolicy::class);
        Gate::policy(Candidate::class, CandidatePolicy::class);

        if (! $this->app->runningInConsole() && request()->isSecure() && is_null(env('SESSION_SECURE_COOKIE'))) {
            config(['session.secure' => true]);
        }
    }
}
