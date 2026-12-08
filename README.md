# andremellow/laravel-standard

The house standard for every Laravel application: one set of rules that every
project and every agent follows, so the same review comment is never given twice.

It ships:

- **Boost guidelines** (`resources/boost/guidelines/core.blade.php`): the rules,
  rendered for the project's architecture choice.
- **Boost skill** `laravel-standard-capture`: turns code-standard feedback into a
  pull request on this repository.
- **`php artisan laravel-standard:setup`**: asks the two per-project questions and
  records them in `composer.json` under `extra.laravel-rules`.
- **`DomainServiceProvider`**: the base provider of a domain module.
- **Pest architecture tests** (`tests/Arch/LaravelStandardTest.php`, installed by setup).

## Install in a project

Laravel Boost is mandatory.

```bash
composer config repositories.laravel-standard vcs git@github.com:andremellow/laravel-standard.git
composer require --dev laravel/boost
composer require andremellow/laravel-standard
php artisan laravel-standard:setup
php artisan boost:update
```

The package is a runtime dependency (not `--dev`) because domain providers extend
`DomainServiceProvider`.

## Project choices

| Key | Values | Meaning |
| --- | --- | --- |
| `extra.laravel-rules.architecture` | `domains` | Business code in `app/Domain/<Name>/`, each with the normal Laravel folders, its routes, views, migrations and factories, and a `<Name>ServiceProvider`. |
| | `standard` | The default Laravel layout. |
| `extra.laravel-rules.toscanini` | `true` / `false` | Whether the project uses Toscanini. |

Until both are recorded, the guidelines tell agents to stop and ask.

## A domain module

```php
namespace App\Domain\Reminders;

use AndreMellow\LaravelStandard\Domain\DomainServiceProvider;
use App\Domain\Reminders\Models\Reminder;
use App\Domain\Reminders\Policies\ReminderPolicy;

final class RemindersServiceProvider extends DomainServiceProvider
{
    protected array $policies = [Reminder::class => ReminderPolicy::class];
}
```

List it in `bootstrap/providers.php`. It loads `routes/web.php` (web middleware),
`routes/api.php` (api middleware, `/api` prefix), `routes/console.php`,
`resources/views` as `reminders::`, `lang/`, `database/migrations` and the
commands in `Console/Commands`.

## Changing the standard

Rules change only through pull requests on this repository, approved by the
owner. Tag a release after merging; projects then run
`composer update andremellow/laravel-standard && php artisan boost:update`.
