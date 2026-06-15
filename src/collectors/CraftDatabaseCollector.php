<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\collectors;

use Mindtwo\Monitoring\Collectors\AbstractCollector;
use Mindtwo\Monitoring\Contracts\TechnologyResolver;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Data\CollectionResult;
use Mindtwo\Monitoring\Support\DatabaseVersion;
use Mindtwo\Monitoring\Technology\EndOfLifeTechnologyResolver;

/**
 * The live database server version from the Craft connection — replacing the
 * base package's CLI client detection.
 */
final class CraftDatabaseCollector extends AbstractCollector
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
        return 'database';
    }

    public function collect(): CollectionResult
    {
        $detected = $this->craft->databaseVersion();

        if ($detected === null) {
            return CollectionResult::failed($this->key(), 'Unable to inspect the Craft database connection.');
        }

        [$driver, $rawVersion] = $detected;
        [$identifier, $version] = DatabaseVersion::normalize($driver, $rawVersion);

        return CollectionResult::ok($this->key(), $this->technologyData(
            $this->technologies->resolve($identifier),
            $version,
            ['detected_via' => 'connection', 'driver' => $driver]
        ));
    }
}
