<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\Support;

/**
 * The thin seam between this plugin and the Craft application. Everything the
 * collectors and configuration need from Craft goes through this interface,
 * so all of it is unit-testable against a fake — no Craft bootstrap required.
 */
interface CraftApi
{
    public function version(): ?string;

    public function edition(): ?string;

    /**
     * Installed plugins keyed by handle: [name, version, enabled, isInstalled].
     *
     * @return array<string, array<string, mixed>>
     */
    public function plugins(): array;

    /**
     * @return array{0: string, 1: string}|null [driver, raw server version]
     */
    public function databaseVersion(): ?array;

    public function devMode(): bool;

    public function environment(): ?string;

    /**
     * The project root (the directory containing composer.json), or null.
     */
    public function basePath(): ?string;

    public function env(string $name): ?string;

    /**
     * Plugin settings with env placeholders already resolved.
     *
     * @return array<string, mixed>
     */
    public function settings(): array;

    /**
     * @return mixed
     */
    public function cacheGet(string $key);

    /**
     * @param  mixed  $value
     */
    public function cacheSet(string $key, $value, int $ttlSeconds): void;
}
