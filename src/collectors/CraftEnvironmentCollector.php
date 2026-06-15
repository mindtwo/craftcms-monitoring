<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\collectors;

use Mindtwo\Monitoring\Collectors\AbstractCollector;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Data\CollectionResult;

/**
 * Operational state of the Craft installation — devMode in production is the
 * classic misconfiguration worth alerting on.
 */
final class CraftEnvironmentCollector extends AbstractCollector
{
    public function __construct(private CraftApi $craft) {}

    public function key(): string
    {
        return 'craft_environment';
    }

    public function collect(): CollectionResult
    {
        return CollectionResult::ok($this->key(), [
            'environment' => $this->craft->environment(),
            'dev_mode' => $this->craft->devMode(),
            'edition' => $this->craft->edition(),
        ]);
    }
}
