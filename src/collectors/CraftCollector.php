<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\collectors;

use Mindtwo\Monitoring\Collectors\AbstractCollector;
use Mindtwo\Monitoring\Contracts\TechnologyResolver;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Data\CollectionResult;
use Mindtwo\Monitoring\Technology\EndOfLifeTechnologyResolver;

/**
 * Craft CMS itself as a first-class technology metric.
 */
final class CraftCollector extends AbstractCollector
{
    private TechnologyResolver $technologies;

    public function __construct(
        private CraftApi $craft,
        ?TechnologyResolver $technologies = null
    ) {
        $this->technologies = $technologies ?? EndOfLifeTechnologyResolver::default();
    }

    public function key(): string
    {
        return 'craft';
    }

    public function unsupportedReason(): ?string
    {
        return $this->craft->version() !== null
            ? null
            : 'The Craft version is unavailable — is Craft bootstrapped?';
    }

    public function collect(): CollectionResult
    {
        $version = $this->craft->version();

        if ($version === null) {
            return CollectionResult::unsupported($this->key(), $this->unsupportedReason());
        }

        return CollectionResult::ok($this->key(), $this->technologyData(
            $this->technologies->resolve('craftcms'),
            $version,
            ['edition' => $this->craft->edition()]
        ));
    }
}
