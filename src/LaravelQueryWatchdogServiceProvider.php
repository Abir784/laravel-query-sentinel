<?php

namespace Abirhossain\LaravelQueryWatchdog;

use Abirhossain\LaravelQueryWatchdog\Http\Controllers\DashboardController;
use Abirhossain\LaravelQueryWatchdog\Listeners\CaptureQueryExecuted;
use Abirhossain\LaravelQueryWatchdog\Services\AlertEngine;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class LaravelQueryWatchdogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/query-watchdog.php', 'query-watchdog');

        $this->app->singleton(AlertEngine::class, AlertEngine::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/query-watchdog.php' => config_path('query-watchdog.php'),
        ], 'query-watchdog-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'query-watchdog-migrations');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'query-watchdog');

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\InstallQueryWatchdogCommand::class,
                Console\PruneQueryWatchdogDataCommand::class,
            ]);
        }

        $this->registerDashboardAuthorization();

        if ((bool) config('query-watchdog.enabled', true)) {
            Event::listen(QueryExecuted::class, CaptureQueryExecuted::class);
        }

        if ((bool) config('query-watchdog.dashboard.enabled', true)) {
            $this->registerDashboardRoutes();
        }
    }

    protected function registerDashboardRoutes(): void
    {
        $ability = (string) config('query-watchdog.dashboard.ability', 'viewQueryWatchdog');
        $middleware = (array) config('query-watchdog.dashboard.middleware', ['web', 'auth']);

        if (! collect($middleware)->contains(static fn (string $item): bool => str_starts_with($item, 'can:'))) {
            $middleware[] = 'can:'.$ability;
        }

        Route::middleware($middleware)
            ->prefix(config('query-watchdog.dashboard.path', 'query-watchdog'))
            ->group(function (): void {
                Route::get('/', [DashboardController::class, 'index'])->name('query-watchdog.dashboard');
                Route::get('/fingerprints/{fingerprint}', [DashboardController::class, 'show'])
                    ->name('query-watchdog.fingerprints.show');
            });
    }

    protected function registerDashboardAuthorization(): void
    {
        $ability = (string) config('query-watchdog.dashboard.ability', 'viewQueryWatchdog');

        Gate::define($ability, function ($user = null): bool {
            if ($user === null) {
                return false;
            }

            if ((bool) config('query-watchdog.dashboard.allow_local', true) && app()->environment('local')) {
                return true;
            }

            $allowedEmails = (array) config('query-watchdog.dashboard.allowed_emails', []);
            $userEmail = strtolower((string) data_get($user, 'email', ''));

            if ($allowedEmails !== [] && in_array($userEmail, array_map('strtolower', $allowedEmails), true)) {
                return true;
            }

            $authorizerClass = config('query-watchdog.dashboard.authorizer');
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
