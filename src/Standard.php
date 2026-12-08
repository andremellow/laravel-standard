<?php

namespace AndreMellow\LaravelStandard;

use Composer\InstalledVersions;

/**
 * Reads the two per-project choices recorded in composer.json under extra.laravel-rules.
 */
final class Standard
{
    public const string DOMAINS = 'domains';

    public const string STANDARD = 'standard';

    public const string PACKAGE = 'andremellow/laravel-standard';

    /**
     * @return array{architecture?: string, toscanini?: bool}
     */
    public static function choices(?string $composerPath = null): array
    {
        $path = $composerPath ?? self::projectPath('composer.json');

        if (! is_file($path)) {
            return [];
        }

        $composer = json_decode((string) file_get_contents($path), true);
        $rules = is_array($composer) ? ($composer['extra']['laravel-rules'] ?? []) : [];

        return is_array($rules) ? $rules : [];
    }

    /**
     * A path in the project root. Works before the application boots, as when
     * Pest collects the architecture tests.
     */
    public static function projectPath(string $path = ''): string
    {
        $root = function_exists('app') && app()->bound('path.base')
            ? app()->basePath()
            : (string) realpath(InstalledVersions::getRootPackage()['install_path']);

        return $path === '' ? $root : $root.DIRECTORY_SEPARATOR.$path;
    }

    public static function architecture(): ?string
    {
        $architecture = self::choices()['architecture'] ?? null;

        return in_array($architecture, [self::DOMAINS, self::STANDARD], true) ? $architecture : null;
    }

    public static function usesDomains(): bool
    {
        return self::architecture() === self::DOMAINS;
    }

    public static function toscanini(): ?bool
    {
        $toscanini = self::choices()['toscanini'] ?? null;

        return is_bool($toscanini) ? $toscanini : null;
    }

    public static function isConfigured(): bool
    {
        return self::architecture() !== null && self::toscanini() !== null;
    }
}
