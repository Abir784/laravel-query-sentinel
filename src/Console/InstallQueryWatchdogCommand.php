<?php

namespace Abirhossain\LaravelQueryWatchdog\Console;

use Illuminate\Console\Command;

class InstallQueryWatchdogCommand extends Command
{
    protected $signature = 'query-watchdog:install {--migrate : Run migrations after publishing files}';

    protected $description = 'Install Laravel Query Watchdog by publishing config and migrations.';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'query-watchdog-config']);
        $this->call('vendor:publish', ['--tag' => 'query-watchdog-migrations']);

        if ((bool) $this->option('migrate')) {
            $this->call('migrate');
        }

        $this->components->info('Laravel Query Watchdog installed successfully.');

        return self::SUCCESS;
    }
}
