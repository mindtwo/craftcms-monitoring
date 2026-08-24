<?php

declare(strict_types=1);

use Mindtwo\Monitoring\Craft\Support\SnapshotSummary;
use Mindtwo\Monitoring\Data\CollectionResult;
use Mindtwo\Monitoring\Data\Snapshot;
use Mindtwo\Monitoring\Data\Source;

function summarySnapshot(): Snapshot
{
    return new Snapshot(
        Snapshot::SCHEMA_VERSION,
        '2026-01-01T00:00:00+00:00',
        'production',
        Source::plugin(Source::TYPE_CRAFT, 'mindtwo/craftcms-monitoring')
    );
}

test('rows render one metric per result in snapshot order', function () {
    $snapshot = summarySnapshot()
        ->add(CollectionResult::ok('craft', ['technology' => 'craft-cms', 'version' => '5.10.9']))
        ->add(CollectionResult::failed('database', 'Unable to inspect the Craft database connection.'));

    $rows = SnapshotSummary::rows($snapshot);

    expect($rows)->toBe([
        ['craft', 'ok', 'craft-cms 5.10.9'],
        ['database', 'failed', 'Unable to inspect the Craft database connection.'],
    ]);
});

test('technology results summarize as name and version', function () {
    $result = CollectionResult::ok('php', ['technology' => 'php', 'version' => '8.3.14']);

    expect(SnapshotSummary::summarize($result))->toBe('php 8.3.14');
});

test('a technology without a version omits it', function () {
    $result = CollectionResult::ok('redis', ['technology' => 'redis']);

    expect(SnapshotSummary::summarize($result))->toBe('redis');
});

test('counted results summarize as an entry count', function () {
    $result = CollectionResult::ok('craft_plugins', ['count' => 12, 'plugins' => []]);

    expect(SnapshotSummary::summarize($result))->toBe('12 entries');
});

test('errors win over data and are truncated', function () {
    $long = str_repeat('x', 80);
    $result = CollectionResult::failed('git', $long);

    expect(SnapshotSummary::summarize($result))
        ->toBe(str_repeat('x', 70).'…');
});

test('empty data summarizes as an empty string', function () {
    expect(SnapshotSummary::summarize(CollectionResult::ok('os')))->toBe('');
});

test('arbitrary data falls back to compact json', function () {
    $result = CollectionResult::ok('craft_environment', ['dev_mode' => true]);

    expect(SnapshotSummary::summarize($result))->toBe('{"dev_mode":true}');
});
