<?php

namespace App\Providers;

use App\Policies\EvaluationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        Gate::define('evaluation.view', [EvaluationPolicy::class, 'view']);
        Gate::define('evaluation.submit', [EvaluationPolicy::class, 'submit']);
        Gate::define('evaluation.self-assign', [EvaluationPolicy::class, 'selfAssign']);
        Gate::define('evaluation.mark-absent', [EvaluationPolicy::class, 'markAbsent']);
        URL::forceHttps(app()->isProduction());
    }
}
