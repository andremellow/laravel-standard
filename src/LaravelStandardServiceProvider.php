<?php

namespace AndreMellow\LaravelStandard;

use AndreMellow\LaravelStandard\Console\SetupCommand;
use Illuminate\Support\ServiceProvider;

final class LaravelStandardServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([SetupCommand::class]);

        $this->publishes([
            __DIR__.'/../stubs/ArchitectureTest.php.stub' => base_path('tests/Arch/LaravelStandardTest.php'),
        ], 'laravel-standard-arch');
    }
}
