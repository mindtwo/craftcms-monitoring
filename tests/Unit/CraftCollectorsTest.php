<?php

declare(strict_types=1);

use Mindtwo\Monitoring\Craft\collectors\CraftCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftDatabaseCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftEnvironmentCollector;
use Mindtwo\Monitoring\Craft\collectors\CraftPluginsCollector;
use Mindtwo\Monitoring\Craft\Tests\Fakes\FakeCraftApi;

test('craft is reported as the craft-cms technology', function () {
    $result = (new CraftCollector(fakeCraft()))->collect();

    expect($result->status)->toBe('ok')
        ->and($result->data)->toBe([
            'technology' => 'craft-cms',
            'version' => '5.6.0',
            'edition' => 'pro',
        ]);
});

test('an unbooted craft application marks the collector unsupported', function () {
    $craft = new FakeCraftApi;
    $craft->version = null;

    $collector = new CraftCollector($craft);

    expect($collector->supported())->toBeFalse()
        ->and($collector->collect()->status)->toBe('unsupported');
});

test('craft plugins are listed with versions and enabled state', function () {
    $craft = fakeCraft();
    $craft->plugins = [
        'seo' => ['name' => 'SEO Suite', 'version' => '4.1.0', 'isEnabled' => true, 'isInstalled' => true],
        'legacy' => ['name' => 'Legacy', 'version' => '1.0.0', 'isEnabled' => false, 'isInstalled' => true],
    ];

    $result = (new CraftPluginsCollector($craft))->collect();

    expect($result->status)->toBe('ok')
        ->and($result->data['count'])->toBe(2)
        ->and($result->data['enabled_count'])->toBe(1)
        ->and($result->data['plugins'][0])->toBe([
            'handle' => 'seo',
            'name' => 'SEO Suite',
            'version' => '4.1.0',
            'enabled' => true,
            'installed' => true,
        ]);
});

test('the live database version is normalized including mariadb detection', function () {
    $craft = fakeCraft();
    $craft->databaseVersion = ['mysql', '5.5.5-10.11.6-MariaDB-1:10.11.6+maria~ubu2204'];

    $result = (new CraftDatabaseCollector($craft))->collect();

    expect($result->status)->toBe('ok')
        ->and($result->data['technology'])->toBe('mariadb')
        ->and($result->data['version'])->toBe('10.11.6')
        ->and($result->data['detected_via'])->toBe('connection');
});

test('an unavailable database connection fails the metric', function () {
    $craft = fakeCraft();
    $craft->databaseVersion = null;

    expect((new CraftDatabaseCollector($craft))->collect()->status)->toBe('failed');
});

test('the environment collector reports devMode and environment', function () {
    $craft = fakeCraft();
    $craft->devMode = true;
    $craft->environment = 'staging';

    $result = (new CraftEnvironmentCollector($craft))->collect();

    expect($result->data)->toBe([
        'environment' => 'staging',
        'dev_mode' => true,
        'edition' => 'pro',
    ]);
});
