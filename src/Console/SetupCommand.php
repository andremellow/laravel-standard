<?php

namespace AndreMellow\LaravelStandard\Console;

use AndreMellow\LaravelStandard\Standard;
use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

final class SetupCommand extends Command
{
    protected $signature = 'laravel-standard:setup
        {--architecture= : domains or standard}
        {--toscanini= : yes or no}';

    protected $description = 'Record the project choices of the Laravel standard and install its architecture tests';

    public function handle(Filesystem $files): int
    {
        if (! InstalledVersions::isInstalled('laravel/boost')) {
            $this->components->error('Laravel Boost is required. Run: composer require laravel/boost --dev && php artisan boost:install');

            return self::FAILURE;
        }

        $current = Standard::choices();

        $architecture = $this->option('architecture') ?? select(
            label: 'How is the application organised?',
            options: [
                Standard::DOMAINS => 'Domain modules: app/Domain/<Name>/ with the Laravel folders inside',
                Standard::STANDARD => 'Standard Laravel layout',
            ],
            default: $current['architecture'] ?? Standard::DOMAINS,
        );

        if (! in_array($architecture, [Standard::DOMAINS, Standard::STANDARD], true)) {
            $this->components->error('--architecture must be "domains" or "standard".');

            return self::FAILURE;
        }

        $toscanini = $this->option('toscanini') !== null
            ? filter_var($this->option('toscanini'), FILTER_VALIDATE_BOOLEAN)
            : confirm(label: 'Does this project use Toscanini?', default: $current['toscanini'] ?? true);

        $this->record(base_path('composer.json'), $architecture, $toscanini);
        $this->installArchitectureTest($files);
        $this->registerWithBoost(base_path('boost.json'));

        $this->components->info("Recorded architecture [{$architecture}] and Toscanini [".($toscanini ? 'yes' : 'no').'].');
        $this->components->bulletList(array_filter([
            'Run php artisan boost:update so the agents receive the guidelines.',
            $toscanini ? 'Install Toscanini in this repository if it is not there yet.' : null,
        ]));

        return self::SUCCESS;
    }

    private function record(string $path, string $architecture, bool $toscanini): void
    {
        $composer = json_decode((string) file_get_contents($path), true);

        if (! is_array($composer)) {
            throw new RuntimeException("{$path} is not valid JSON.");
        }

        $composer['extra']['laravel-rules'] = [
            'architecture' => $architecture,
            'toscanini' => $toscanini,
        ];

        file_put_contents(
            $path,
            json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
        );
    }

    /**
     * Boost reads a third-party package's guidelines only when boost.json
     * lists it under "packages".
     */
    private function registerWithBoost(string $path): void
    {
        $config = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

        if (! is_array($config)) {
            throw new RuntimeException("{$path} is not valid JSON.");
        }

        $packages = $config['packages'] ?? [];

        if (in_array(Standard::PACKAGE, $packages, true)) {
            return;
        }

        $packages[] = Standard::PACKAGE;
        sort($packages);
        $config['packages'] = $packages;

        file_put_contents($path, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        $this->components->info('Registered the guidelines in boost.json.');
    }

    private function installArchitectureTest(Filesystem $files): void
    {
        $target = base_path('tests/Arch/LaravelStandardTest.php');

        if ($files->exists($target)) {
            return;
        }

        $files->ensureDirectoryExists(dirname($target));
        $files->copy(__DIR__.'/../../stubs/ArchitectureTest.php.stub', $target);
        $this->components->info('Installed tests/Arch/LaravelStandardTest.php.');
    }
}
