<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft;

use Mindtwo\Monitoring\Collectors\DefaultCollectors;
use Mindtwo\Monitoring\Craft\collectors\CraftCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftDatabaseCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftEnvironmentCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftPluginsCollector;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Craft\Support\CraftConfigurationRepository;
use Mindtwo\Monitoring\Data\Source;
use Mindtwo\Monitoring\Monitor;
use Mindtwo\Monitoring\SnapshotBuilder;
use Mindtwo\Monitoring\SnapshotFactory;
use Mindtwo\Monitoring\Transport\HmacRequestSigner;
use Mindtwo\Monitoring\Transport\HttpTransport;

/**
 * Assembles a fully wired Monitor for this Craft installation: the base
 * collector catalog against the project root plus the Craft collectors, with
 * the HTTP push transport from the configuration.
 */
final class MonitorFactory
{
    public static function make(CraftApi $craft, ?CraftConfigurationRepository $config = null): Monitor
    {
        $config ??= new CraftConfigurationRepository($craft);

        $projectRoot = $craft->basePath() ?? (string) getcwd();
        $projectKey = $config->credentials()->projectKey;

        $factory = new SnapshotFactory(
            Source::plugin(Source::TYPE_CRAFT, 'mindtwo/craftcms-monitoring'),
            $craft->environment() ?? 'production',
            $projectKey !== '' ? $projectKey : null
        );

        $transport = new HttpTransport(
            $config->endpoint(),
            $config->credentials(),
            new HmacRequestSigner,
            max(1, $config->integer('timeout'))
        );

        $monitor = new Monitor(new SnapshotBuilder($factory), $transport);

        $monitor->replace(...DefaultCollectors::make(projectRoot: $projectRoot));
        $monitor->replace(
            new CraftCollector($craft),
            new CraftPluginsCollector($craft),
            new CraftDatabaseCollector($craft),
            new CraftEnvironmentCollector($craft),
        );

        return $monitor;
    }

    private function __construct()
    {
        // Static factory — never instantiated.
    }
}
