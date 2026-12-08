# Global rules

## Laravel projects

Every Laravel project follows `andremellow/laravel-standard`, delivered by Laravel Boost.

Before writing code in a Laravel repository, check `composer.json`:

1. `laravel/boost` is required.
2. `andremellow/laravel-standard` is required.
3. `extra.laravel-rules.architecture` and `extra.laravel-rules.toscanini` are set.

If any is missing, stop and ask the owner before developing; offer to run the
install steps from the package README.

When the owner gives feedback about how code is written, ask whether it becomes a
global rule; if yes, follow the package's `laravel-standard-capture` skill.
