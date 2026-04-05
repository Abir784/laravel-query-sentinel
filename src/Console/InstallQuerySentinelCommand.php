<?php

namespace Abirhossain\LaravelQuerySentinel\Console;

use Illuminate\Console\Command;

class InstallQuerySentinelCommand extends Command
{
    protected $signature = 'query-sentinel:install {--migrate : Run migrations after publishing files}';

    protected $description = 'Install Laravel Query Sentinel by publishing config and migrations.';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'query-sentinel-config']);
        $this->call('vendor:publish', ['--tag' => 'query-sentinel-migrations']);

        if ((bool) $this->option('migrate')) {
            $this->call('migrate');
        }

        $this->components->info('Laravel Query Sentinel installed successfully.');

        return self::SUCCESS;
    }
}
