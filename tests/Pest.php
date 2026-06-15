<?php

declare(strict_types=1);

use Mindtwo\Monitoring\Craft\Tests\Fakes\FakeCraftApi;

function fakeCraft(): FakeCraftApi
{
    $craft = new FakeCraftApi;
    $craft->settings = [
        'projectKey' => 'prj_test',
        'secret' => 'test-secret',
    ];

    return $craft;
}
