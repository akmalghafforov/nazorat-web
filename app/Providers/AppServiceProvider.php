<?php

namespace App\Providers;

use App\Models\Operation;
use App\Models\Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        Paginator::useTailwind();
    }
}
