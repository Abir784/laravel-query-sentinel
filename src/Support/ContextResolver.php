<?php

namespace Abirhossain\LaravelQuerySentinel\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

class ContextResolver
{
    public function __construct(private readonly Application $app)
    {
    }

    public function current(): array
    {
        $request = $this->app->bound('request') ? $this->app->make('request') : null;

        return [
            'route_name' => $this->routeName($request),
            'controller_action' => $this->controllerAction($request),
            'command_name' => $this->runningCommand(),
            'job_class' => $this->runningJobClass(),
            'environment' => $this->app->environment(),
            'app_version' => $this->appVersion(),
        ];
    }

    private function routeName(?Request $request): ?string
    {
        return $request?->route()?->getName();
    }

    private function controllerAction(?Request $request): ?string
    {
        return $request?->route()?->getActionName();
    }

    private function runningCommand(): ?string
    {
        return $this->app->runningInConsole() ? ($_SERVER['argv'][1] ?? null) : null;
    }

    private function runningJobClass(): ?string
    {
        return null;
    }

    private function appVersion(): ?string
    {
        return config('app.version');
    }
}
