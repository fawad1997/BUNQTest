<?php

declare(strict_types=1);

namespace App\Application;

/**
 * Application settings.
 */
final class Settings
{
    /** @param array<string, mixed> $settings */
    public function __construct(private readonly array $settings)
    {
    }

    /**
     * @param string $key
     * @return mixed
     */
    public function get(string $key): mixed
    {
        return $this->settings[$key] ?? null;
    }

    /**
     * Build default settings, respecting environment overrides.
     */
    public static function load(): self
    {
        $baseDir = dirname(__DIR__, 2);

        return new self([
            'db' => [
                'path' => getenv('DB_PATH') ?: $baseDir . '/database/database.sqlite',
            ],
            'app' => [
                'displayErrorDetails' => (bool) (getenv('APP_DEBUG') ?: false),
            ],
        ]);
    }
}
