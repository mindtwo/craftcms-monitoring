<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\Support;

use Craft;
use craft\console\Application as ConsoleApplication;
use craft\helpers\App;
use craft\web\Application as WebApplication;
use Mindtwo\Monitoring\Craft\models\Settings;
use Mindtwo\Monitoring\Craft\Plugin;
use Throwable;

/**
 * Real Craft implementation. Every call is guarded so the class degrades to
 * null/empty results instead of throwing when the application is not fully
 * booted.
 */
final class NativeCraftApi implements CraftApi
{
    public function version(): ?string
    {
        try {
            return $this->app()?->getVersion();
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function edition(): ?string
    {
        try {
            $edition = $this->app()?->getEditionName();

            return $edition !== null ? strtolower($edition) : null;
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function plugins(): array
    {
        try {
            $info = $this->app()?->getPlugins()->getAllPluginInfo() ?? [];
        } catch (Throwable $exception) {
            return [];
        }

        $plugins = [];

        foreach ($info as $handle => $meta) {
            if (is_string($handle) && is_array($meta)) {
                $plugins[$handle] = $meta;
            }
        }

        return $plugins;
    }

    public function databaseVersion(): ?array
    {
        try {
            $connection = $this->app()?->getDb();

            if ($connection === null) {
                return null;
            }

            return [(string) $connection->getDriverName(), (string) $connection->getServerVersion()];
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function devMode(): bool
    {
        try {
            return (bool) ($this->app()?->getConfig()->getGeneral()->devMode ?? false);
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function environment(): ?string
    {
        return $this->app()?->env;
    }

    public function basePath(): ?string
    {
        try {
            $root = Craft::getAlias('@root');

            return is_string($root) && $root !== '' ? $root : null;
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function env(string $name): ?string
    {
        $value = App::env($name);

        if ($value === null || $value === false) {
            return null;
        }

        if ($value === true) {
            return '1';
        }

        return is_scalar($value) ? (string) $value : null;
    }

    public function settings(): array
    {
        $settings = Plugin::getInstance()?->getSettings();

        return $settings instanceof Settings ? $settings->toConfigArray() : [];
    }

    public function cacheGet(string $key)
    {
        try {
            $value = $this->app()?->getCache()?->get($key);

            return $value === false ? null : $value;
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function cacheSet(string $key, $value, int $ttlSeconds): void
    {
        try {
            $this->app()?->getCache()?->set($key, $value, $ttlSeconds);
        } catch (Throwable $exception) {
            // Caching is best-effort.
        }
    }

    private function app(): WebApplication|ConsoleApplication|null
    {
        $app = Craft::$app;

        return $app instanceof WebApplication || $app instanceof ConsoleApplication ? $app : null;
    }
}
