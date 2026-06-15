<?php

declare(strict_types=1);

use Mindtwo\Monitoring\Craft\Support\CraftConfigurationRepository;
use Mindtwo\Monitoring\Craft\Tests\Fakes\FakeCraftApi;

test('control panel settings are the primary source', function () {
    $credentials = (new CraftConfigurationRepository(fakeCraft()))->credentials();

    expect($credentials->projectKey)->toBe('prj_test')
        ->and($credentials->secret)->toBe('test-secret')
        ->and($credentials->isComplete())->toBeTrue();
});

test('environment variables are used when settings are blank', function () {
    $craft = new FakeCraftApi;
    $craft->settings = ['projectKey' => ''];
    $craft->envs = [
        'MONITORING_PROJECT_KEY' => 'prj_from_env',
        'MONITORING_SECRET' => 'secret_from_env',
    ];

    $credentials = (new CraftConfigurationRepository($craft))->credentials();

    expect($credentials->projectKey)->toBe('prj_from_env')
        ->and($credentials->secret)->toBe('secret_from_env');
});

test('settings beat environment variables', function () {
    $craft = fakeCraft();
    $craft->settings['endpoint'] = 'https://from-settings.example';
    $craft->envs['MONITORING_ENDPOINT'] = 'https://from-env.example';

    expect((new CraftConfigurationRepository($craft))->endpoint())->toBe('https://from-settings.example');
});

test('secure defaults apply when nothing is configured', function () {
    $repository = new CraftConfigurationRepository(new FakeCraftApi);

    expect($repository->credentials()->isComplete())->toBeFalse()
        ->and($repository->endpoint())->toBe('https://monitoring.mindtwo.com/api/monitoring')
        ->and($repository->ipAllowList())->toBe([])
        ->and($repository->enabled())->toBeTrue()
        ->and($repository->routeEnabled())->toBeTrue()
        ->and($repository->integer('cacheSeconds'))->toBe(300)
        ->and($repository->integer('rateLimitPerMinute'))->toBe(10)
        ->and($repository->integer('signatureTolerance'))->toBe(300)
        ->and($repository->integer('timeout'))->toBe(15);
});

test('the ip allow-list parses comma-separated strings', function () {
    $craft = fakeCraft();
    $craft->settings['ipAllowList'] = ' 10.0.0.0/8 , 203.0.113.10 ,, ';

    expect((new CraftConfigurationRepository($craft))->ipAllowList())
        ->toBe(['10.0.0.0/8', '203.0.113.10']);
});

test('boolean settings understand string representations from env', function () {
    $craft = new FakeCraftApi;
    $craft->envs['MONITORING_ENABLED'] = 'false';

    expect((new CraftConfigurationRepository($craft))->enabled())->toBeFalse();
});

test('disabling the master switch disables the route', function () {
    $craft = fakeCraft();
    $craft->settings['enabled'] = false;
    $craft->settings['routeEnabled'] = true;

    expect((new CraftConfigurationRepository($craft))->routeEnabled())->toBeFalse();
});
