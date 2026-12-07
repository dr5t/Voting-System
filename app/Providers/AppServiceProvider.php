<?php

namespace App\Providers;

use App\Models\Candidate;
use App\Models\Election;
use App\Policies\CandidatePolicy;
use App\Policies\ElectionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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

        $httpsAppUrl = str_starts_with((string) config('app.url'), 'https://');

        if ($httpsAppUrl) {
            URL::forceScheme('https');
        }

        if (! $this->app->runningInConsole() && ($httpsAppUrl || request()->isSecure()) && is_null(config('session.secure'))) {
            config(['session.secure' => true]);
        }
    }
}
