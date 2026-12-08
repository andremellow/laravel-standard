@php
    $architecture = \AndreMellow\LaravelStandard\Standard::architecture();
    $toscanini = \AndreMellow\LaravelStandard\Standard::toscanini();
@endphp
# Laravel Standard (andremellow/laravel-standard)

This is the house standard for every Laravel application of this owner. It applies to every change, whether a person or an agent writes it. It builds on the Laravel documentation and the Boost `laravel-best-practices` skill, and settles the points where sources disagree.

@if ($architecture === null || $toscanini === null)
## Stop: this project is not set up

The project choices are missing from `composer.json` (`extra.laravel-rules`). Before writing code, ask the owner to run `php artisan laravel-standard:setup`, which asks two questions (domain modules or the standard layout; Toscanini or not), and then `php artisan boost:update`.

@endif
## Precedence

- These rules override "follow what the codebase already does". Existing code that violates them is legacy, not precedent: never copy a violation into new code, even when a sibling file does it.
- When you touch a file that contains a violation, fix it if the fix is small and covered by tests; otherwise leave it and list it in the change summary.
- Being documented by Laravel does not make an approach acceptable here. Use the approach these rules name for the responsibility at hand.
- A deviation needs a concrete reason (correctness, atomicity, measured performance) written in the spec or pull request, plus a test that pins the reason.
- Project rules (the repository's AGENTS.md and `.ai/guidelines`) add to these rules. Where they conflict, ask the owner which wins, and record the answer.

@if ($architecture === 'domains')
## Architecture: domain modules

Business code is grouped by domain. Each domain is a folder that looks like a small Laravel package: inside it are the same folders Laravel uses, so anyone who knows Laravel knows where to look, and a domain could be copied out as a package.

```
app/Domain/<Name>/
├── Actions/  Services/  Models/  Enums/  Policies/  Contracts/  Data/  Exceptions/  Support/
├── Http/Controllers/  Http/Requests/  Http/Resources/  Http/Middleware/
├── Livewire/  Jobs/  Events/  Listeners/  Observers/  Mail/  Notifications/  Console/Commands/  Gateways/
├── routes/web.php  routes/api.php  routes/console.php
├── resources/views/            → view('<kebab-name>::...')
├── lang/
├── database/migrations/        → loaded by the domain's provider
├── database/factories/         → linked with #[UseFactory] on the model
└── <Name>ServiceProvider.php   → extends AndreMellow\LaravelStandard\Domain\DomainServiceProvider

tests/Feature/<Name>/...  and  tests/Unit/<Name>/...
```

- Create only the folders a domain needs. A folder name means what Laravel means by it: `Events/` holds Laravel events only, `Jobs/` queued jobs only. Something that is not that Laravel concept gets a name for what it is (a WorkOS webhook payload is `Data/`, not `Events/`).
- There are no `Domain`, `Application`, `Infrastructure` or `Presentation` layer folders.
- Each domain has one `<Name>ServiceProvider`, listed in `bootstrap/providers.php`. Extending `DomainServiceProvider` loads its routes, namespaced views, translations, migrations and console commands, and registers the policies and listeners it declares in `$policies` and `$listen`. Livewire components are registered with `Livewire::addLocation(classNamespace: ...)` in that provider.
- Migrations keep their timestamped file names, so `php artisan migrate` runs every domain's migrations in date order as if they shared one folder. `php artisan migrate:status` shows the full sequence.
- Factories live in `database/factories` inside the domain, with the namespace `App\Domain\<Name>\Database\Factories`; the model declares `#[UseFactory(...)]` and the factory declares `$model`.
- PSR-4 cannot map that lowercase folder on a case-sensitive file system, so `composer.json` autoloads it with `"classmap": ["app/Domain/*/database/factories"]`. Add the entry with the first domain factory: while no folder matches, `composer dump-autoload` fails.
- Code every domain shares stays in the standard Laravel folders: `app/Models/User.php`, `app/Enums/Permission.php`, `app/Providers`, global middleware, `app/Support`.
- A domain uses another domain only through that domain's Actions, Services, Contracts and events. It does not write to another domain's tables.
- Tests stay in `tests/`, mirroring the domains (`tests/Feature/<Name>/...`).
- A queued job keeps its fully qualified class name once released: serialized payloads in the queue reference it. Move a job only after the queue holds no payload of the old class.

@elseif ($architecture === 'standard')
## Architecture: standard Laravel layout

This project uses the default Laravel folders (`app/Actions`, `app/Services`, `app/Models`, `app/Enums`, `app/Http/...`, `database/migrations`, `resources/views`). Do not introduce domain or layer folders. If the application grows a second clear business domain, propose moving to domain modules instead of mixing layouts.

- A folder name means what Laravel means by it: `Events/` holds Laravel events only, `Jobs/` queued jobs only.
- A queued job keeps its fully qualified class name once released: move a job only after the queue holds no payload of the old class.

@endif
## Layers and responsibilities

| Layer | May do | Must not do |
| --- | --- | --- |
| Controller | Authorize, receive a Form Request, call a Service to read or an Action to change state, return a Resource, response or view | Queries, transactions, business rules |
| Livewire component | Hold UI state, validate input with a Form object, call a Service to read and an Action to change state | Eloquent queries, writes, transactions, locks, raw SQL, business rules |
| Action | One use case: authorize, apply the business rules, own the transaction, call Services for data, dispatch Notifications, Jobs or Gateways | Build Eloquent queries, render UI, read the request or session |
| Service | Data access for one domain: every select, create, update, delete and lock, plus what exists only because of that query (scopes, eager loading, pagination, not-found and write-failure errors) | Business rules, authorization, sending mail, calling external systems |
| Gateway | Talk to one external system behind a contract; translate our data to the provider and back; throw on failure | Business rules or database access |
| Notification / Mailable | Receive prepared data and send it | Validate, query or decide anything |
| Model | Relationships, casts, named scopes, domain predicates | Executing queries for callers, orchestration, HTTP or session concerns |
| Job / Command / Listener / Observer / Policy | Resolve input and call an Action, or ask a Service | Build queries or duplicate an Action's logic |
| Blade view | Present data it was given | Run queries, including lazy relationship loads |

- **Service rule:** code belongs in a Service when it exists only because of a query. If it still makes sense without that query, it belongs in an Action.
- One Service per specific domain (`CertificateNotificationService`, not `NotificationService`). Split by subdomain when it grows past one responsibility.
- An Action has one public `handle()` method, private helpers for that use case, and a verb-phrase name (`ArchiveCertificate`, `PaySubscription`). A multi-step flow is an Action that calls smaller Actions, or a chain of Jobs. Do not wrap Actions in a Service facade.
- Repositories and Gateways with an interface exist only for external systems. Do not wrap Eloquent in a repository.
- External calls never run inside a database transaction: record the pending state, call the Gateway, then record the outcome.
- Collaborators are constructor-injected. UI code calls an Action for every state change, even a one-line update.

## Persistence

- Write through Eloquent: `Model::create()`, `$model->update()`, `$model->delete()`, and relationship methods such as `create()`, `sync()` and `attach()`. Pass only validated data.
- Do not use `DB::table()` or the query builder on a table that has a model, for reads, writes or locks.
- Lock rows with Eloquent inside a transaction (`Model::query()->whereKey($id)->lockForUpdate()->first()`), from a Service method the Action calls.
- Open transactions only in Actions, as `DB::transaction($callback, attempts: 3)`. Deadlocks and serialization failures rely on that retry; do not catch `QueryException` and translate driver error codes by hand. When the attempts are exhausted, show the one shared, friendly "try again" message.
- Raw SQL (`whereRaw`, `orderByRaw`, `DB::raw`) only inside a named model scope or a Service, with bindings and a test. Never branch on the database driver outside a scope.
- Start queries with `Model::query()`. Paginate every listing; use `chunkById()` or `lazyById()` for batch work; eager-load to avoid N+1 queries.
- Any paginated or user-visible list has a deterministic `orderBy` with an `id` tie-breaker.

## Models

- Declare `$fillable` explicitly. Never `$guarded = []`, `$guarded = ['id']` or `Model::unguard()`.
- Repeated query predicates (status, lifecycle, tenant) become named scopes.
- Every status, type or result column is a backed enum with a model cast. Never compare against string literals.
- Dates are cast (`datetime`, `immutable_datetime`, `date`) and handled as Carbon.
- Tenant scoping belongs in a global scope or a relationship.

## Validation

- HTTP input uses Form Requests; Livewire input uses Livewire Form objects. No inline `validate([...])` arrays in components or controllers.
- Rules are arrays, never pipe strings.
- Uniqueness uses `Rule::unique(...)->where(...)->ignore(...)`.
- An Action checks only the rules that need a lock or the current database state, and throws a `ValidationException` or a domain exception.

## Authorization

- Global abilities are Gates and record abilities are Policies, keyed by a permission catalog enum.
- Every Action that changes state calls `Gate::authorize()` or the relevant Policy, even when the route is already protected.
- UI visibility (`@@can`, `$user->can()`) mirrors the backend decision and never replaces it.

## Dependencies

- Constructor injection, or method injection in container-invoked methods (`handle`, `mount`, `boot`, controller actions).
- `app()`, `resolve()` and `App::make()` only in service providers, bootstrap files and tests.
- Environment values only through `config()`; `env()` appears only in `config/*.php`.

## Queues, mail and notifications

- Dispatch with `Job::dispatch()` or `dispatch()`. Configure connection and queue in `config/queue.php`, on the job or in the Action.
- Jobs dispatched inside a transaction use `afterCommit()`. The one exception is a job stored by the `database` queue on the same connection as the transaction (transactional outbox): it uses `beforeCommit()` so the job row commits or rolls back with the data, and the reason is documented on the job.
- Mail goes through Mailables or Notifications on a named mailer.
- Every outbound HTTP call has a timeout, and every external HTTP call is faked in tests.

## Errors and logging

- Do not swallow exceptions. When you catch one to add context, rethrow it or `report()` it with identifiers.
- Do not turn infrastructure failures into validation messages, except the shared retry message after `attempts` is exhausted.

## Naming, language and style

- Laravel naming: singular models and controllers, plural snake_case tables, alphabetical singular pivot tables, dot-notation route names, PascalCase enum cases, kebab-case config files.
- English is the source language for code, interface strings and translation keys. Other languages live only in `lang/<locale>` (Portuguese in `lang/pt_BR`).
- Pint with the `laravel` preset: run `vendor/bin/pint --dirty`.
- PHPDoc array shapes on array parameters and returns. Inline comments only for genuinely non-obvious logic.

## Tests

- Pest. Tests ship with the code they cover; writing them first is not required.
- Every behavior change has a feature test covering the granted path, the denied path and validation failures.
- Build data with factories and their states, never `DB::table()` inserts.
- Fake external services (HTTP, mail, queue, storage) unless the test exists to verify that integration.
- `tests/Arch/LaravelStandardTest.php` comes from this package. Never weaken it to make a change pass.

## New rules

When the owner gives feedback about code standards, ask whether it becomes a global rule. If yes, use the `laravel-standard-capture` skill to propose it as a pull request on `andremellow/laravel-standard`.
@if ($toscanini === true)

## Toscanini

This project uses Toscanini. Follow its agents and gates as installed in the repository.
@endif
