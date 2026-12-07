<?php

namespace App\Providers;

use App\Models\Operation;
use App\Models\Report;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Super administrators may do everything, except bypass report locks
        // (ReportPolicy decides for them too).
        Gate::before(function ($user, string $ability, array $arguments) {
            $target = $arguments[0] ?? null;
            if (in_array($target, [Report::class, Operation::class], true) || $target instanceof Report || $target instanceof Operation) {
                return null;
            }

            return $user->isSuperAdmin() ? true : null;
        });

        // Login attempts per client IP (the per-account limits live in LoginController).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by('login-ip|'.$request->ip()));

        // Non-numeric ids are a 404, not a database error.
        foreach (['report', 'institution', 'substance', 'user', 'operation'] as $parameter) {
            Route::pattern($parameter, '[0-9]+');
        }

        Paginator::useTailwind();
    }
}
