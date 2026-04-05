<?php

namespace Abirhossain\LaravelQuerySentinel;

use Abirhossain\LaravelQuerySentinel\Http\Controllers\DashboardController;
use Abirhossain\LaravelQuerySentinel\Listeners\CaptureQueryExecuted;
use Abirhossain\LaravelQuerySentinel\Services\AlertEngine;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class LaravelQuerySentinelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/query-sentinel.php', 'query-sentinel');

        $this->app->singleton(AlertEngine::class, AlertEngine::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/query-sentinel.php' => config_path('query-sentinel.php'),
        ], 'query-sentinel-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'query-sentinel-migrations');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'query-sentinel');

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\InstallQuerySentinelCommand::class,
                Console\PruneQuerySentinelDataCommand::class,
            ]);
        }

        $this->registerDashboardAuthorization();

        if ((bool) config('query-sentinel.enabled', true)) {
            Event::listen(QueryExecuted::class, CaptureQueryExecuted::class);
        }

        if ((bool) config('query-sentinel.dashboard.enabled', true)) {
            $this->registerDashboardRoutes();
        }
    }

    protected function registerDashboardRoutes(): void
    {
        $ability = (string) config('query-sentinel.dashboard.ability', 'viewQuerySentinel');
        $middleware = (array) config('query-sentinel.dashboard.middleware', ['web', 'auth']);

        if (! collect($middleware)->contains(static fn (string $item): bool => str_starts_with($item, 'can:'))) {
            $middleware[] = 'can:'.$ability;
        }

        Route::middleware($middleware)
            ->prefix(config('query-sentinel.dashboard.path', 'query-sentinel'))
            ->group(function (): void {
                Route::get('/', [DashboardController::class, 'index'])->name('query-sentinel.dashboard');
                Route::get('/fingerprints/{fingerprint}', [DashboardController::class, 'show'])
                    ->name('query-sentinel.fingerprints.show');
            });
    }

    protected function registerDashboardAuthorization(): void
    {
        $ability = (string) config('query-sentinel.dashboard.ability', 'viewQuerySentinel');

        Gate::define($ability, function ($user = null): bool {
            if ($user === null) {
                return false;
            }

            if ((bool) config('query-sentinel.dashboard.allow_local', true) && app()->environment('local')) {
                return true;
            }

            $allowedEmails = (array) config('query-sentinel.dashboard.allowed_emails', []);
            $userEmail = strtolower((string) data_get($user, 'email', ''));

            if ($allowedEmails !== [] && in_array($userEmail, array_map('strtolower', $allowedEmails), true)) {
                return true;
            }

            $authorizerClass = config('query-sentinel.dashboard.authorizer');
            if (is_string($authorizerClass) && class_exists($authorizerClass)) {
                $authorizer = app()->make($authorizerClass);
                if (is_callable($authorizer)) {
                    return (bool) $authorizer($user);
                }
            }

            return false;
        });
    }
}
