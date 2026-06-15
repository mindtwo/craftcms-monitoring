<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\collectors;

use Mindtwo\Monitoring\Collectors\AbstractCollector;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Data\CollectionResult;

/**
 * Installed Craft plugins with versions and enabled state.
 */
final class CraftPluginsCollector extends AbstractCollector
{
    public function __construct(private CraftApi $craft) {}

    public function key(): string
    {
        return 'craft_plugins';
    }

    public function collect(): CollectionResult
    {
        $plugins = [];

        foreach ($this->craft->plugins() as $handle => $info) {
            $plugins[] = [
                'handle' => $handle,
                'name' => isset($info['name']) && is_string($info['name']) ? $info['name'] : $handle,
                'version' => isset($info['version']) && is_string($info['version']) ? $info['version'] : null,
                'enabled' => (bool) ($info['isEnabled'] ?? false),
                'installed' => (bool) ($info['isInstalled'] ?? false),
            ];
        }

        return CollectionResult::ok($this->key(), [
            'count' => count($plugins),
            'enabled_count' => count(array_filter($plugins, static fn (array $plugin): bool => (bool) $plugin['enabled'])),
            'plugins' => $plugins,
        ]);
    }
}
