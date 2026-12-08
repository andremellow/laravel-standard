<?php

namespace AndreMellow\LaravelStandard\Domain;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

/**
 * Base provider for a domain module in app/Domain/<Name>/.
 *
 * It loads what the domain folder holds, the way a package provider would:
 * routes/web.php, routes/api.php and routes/console.php, resources/views
 * (as "<kebab-name>::view"), lang, database/migrations, console commands in
 * Console/Commands, and the policies and listeners the subclass declares.
 */
abstract class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [];

    /**
     * @var array<class-string, list<class-string|array{class-string, string}>>
     */
    protected array $listen = [];

    protected string $apiPrefix = 'api';

    public function boot(): void
    {
        $this->bootDomain();
    }

    protected function bootDomain(): void
    {
        $this->loadDomainRoutes();
        $this->loadDomainResources();
        $this->registerDomainPolicies();
        $this->registerDomainListeners();
        $this->registerDomainCommands();
    }

    protected function domainPath(string $path = ''): string
    {
        $directory = dirname((string) (new ReflectionClass($this))->getFileName());

        return $path === '' ? $directory : $directory.DIRECTORY_SEPARATOR.$path;
    }

    protected function domainNamespace(): string
    {
        return (new ReflectionClass($this))->getNamespaceName();
    }

    protected function viewNamespace(): string
    {
        return Str::kebab(basename($this->domainPath()));
    }

    protected function loadDomainRoutes(): void
    {
        if ($this->app->runningInConsole() && is_file($console = $this->domainPath('routes/console.php'))) {
            require $console;
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        if (is_file($web = $this->domainPath('routes/web.php'))) {
            Route::middleware('web')->group($web);
        }

        if (is_file($api = $this->domainPath('routes/api.php'))) {
            Route::middleware('api')->prefix($this->apiPrefix)->group($api);
        }
    }

    protected function loadDomainResources(): void
    {
        if (is_dir($views = $this->domainPath('resources/views'))) {
            $this->loadViewsFrom($views, $this->viewNamespace());
        }

        if (is_dir($lang = $this->domainPath('lang'))) {
            $this->loadTranslationsFrom($lang, $this->viewNamespace());
            $this->loadJsonTranslationsFrom($lang);
        }

        if (is_dir($migrations = $this->domainPath('database/migrations'))) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    protected function registerDomainPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    protected function registerDomainListeners(): void
    {
        foreach ($this->listen as $event => $listeners) {
            foreach ($listeners as $listener) {
                Event::listen($event, $listener);
            }
        }
    }

    protected function registerDomainCommands(): void
    {
        if (! $this->app->runningInConsole() || ! is_dir($directory = $this->domainPath('Console/Commands'))) {
            return;
        }

        $commands = [];

        foreach (Finder::create()->files()->in($directory)->name('*.php') as $file) {
            $class = $this->domainNamespace().'\\Console\\Commands\\'
                .str_replace([DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $file->getRelativePathname());

            if (class_exists($class) && ! (new ReflectionClass($class))->isAbstract()) {
                $commands[] = $class;
            }
        }

        $this->commands($commands);
    }
}
