<?php

declare(strict_types=1);

use Mindtwo\Monitoring\Craft\MonitorFactory;

test('the monitor combines the base catalog with the craft collectors', function () {
    $craft = fakeCraft();
    $craft->basePath = sys_get_temp_dir();

    $keys = array_keys(MonitorFactory::make($craft)->collectors());

    foreach (['os', 'php', 'composer_packages', 'git'] as $baseKey) {
        expect($keys)->toContain($baseKey);
    }

    foreach (['craft', 'craft_plugins', 'craft_environment', 'database'] as $craftKey) {
        expect($keys)->toContain($craftKey);
    }
});

test('a snapshot through the factory carries craft data and source', function () {
    $craft = fakeCraft();
    $craft->basePath = sys_get_temp_dir();
    $craft->plugins = ['seo' => ['name' => 'SEO', 'version' => '4.1.0', 'isEnabled' => true, 'isInstalled' => true]];

    $payload = MonitorFactory::make($craft)->snapshot()->toArray();

    expect($payload['source']['type'])->toBe('craft')
        ->and($payload['source']['package'])->toBe('mindtwo/craftcms-monitoring')
        ->and($payload['project_key'])->toBe('prj_test')
        ->and($payload['metrics']['craft']['technology'])->toBe('craft-cms')
        ->and($payload['metrics']['craft_plugins']['count'])->toBe(1)
        // The live connection replaces the base CLI database detection.
        ->and($payload['metrics']['database']['detected_via'])->toBe('connection')
        ->and($payload['metrics']['database']['technology'])->toBe('mysql');
});
