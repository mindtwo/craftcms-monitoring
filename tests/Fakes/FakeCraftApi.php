<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\Tests\Fakes;

use Mindtwo\Monitoring\Craft\Support\CraftApi;

/**
 * Array-backed Craft double: every getter is a public property the test
 * arranges, the cache is a recorded array.
 */
final class FakeCraftApi implements CraftApi
{
    public ?string $version = '5.6.0';

    public ?string $edition = 'pro';

    /** @var array<string, array<string, mixed>> */
    public array $plugins = [];

    /** @var array{0: string, 1: string}|null */
    public ?array $databaseVersion = ['mysql', '8.0.36'];

    public bool $devMode = false;

    public ?string $environment = 'production';

    public ?string $basePath = null;

    /** @var array<string, string> */
    public array $envs = [];

    /** @var array<string, mixed> */
    public array $settings = [];

    /** @var array<string, array{0: mixed, 1: int}> value + ttl */
    public array $cache = [];

    public function version(): ?string
    {
        return $this->version;
    }

    public function edition(): ?string
    {
        return $this->edition;
    }

    public function plugins(): array
    {
        return $this->plugins;
    }

    public function databaseVersion(): ?array
    {
        return $this->databaseVersion;
    }

    public function devMode(): bool
    {
        return $this->devMode;
    }

    public function environment(): ?string
    {
        return $this->environment;
    }

    public function basePath(): ?string
    {
        return $this->basePath;
    }

    public function env(string $name): ?string
    {
        return $this->envs[$name] ?? null;
    }

    public function settings(): array
    {
        return $this->settings;
    }

    public function cacheGet(string $key)
    {
        return $this->cache[$key][0] ?? null;
    }

    public function cacheSet(string $key, $value, int $ttlSeconds): void
    {
        $this->cache[$key] = [$value, $ttlSeconds];
    }
}
