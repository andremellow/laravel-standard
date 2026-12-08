# Changelog

## Unreleased

## 0.1.4

- The guidelines say how domain factories autoload: a `classmap` entry for
  `app/Domain/*/database/factories`, because PSR-4 cannot map the lowercase folder.

## 0.1.3

- The capture skill no longer calls the package private: the repository is public.

## 0.1.2

- `Standard::projectPath()` finds the project root before the application boots, so
  the architecture tests load under Pest. Reinstall the test from the stub
  (`tests/Arch/LaravelStandardTest.php`) to pick up the fix.

## 0.1.1

- `laravel-standard:setup` adds the package to `boost.json` "packages"; Boost
  ignores a third-party package's guidelines without it.

## 0.1.0

- Core guidelines, domain-modules and standard-layout architecture, setup command,
  `DomainServiceProvider`, architecture tests and the rule-capture skill.
