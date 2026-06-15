<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\jobs;

use craft\queue\BaseJob;
use Mindtwo\Monitoring\Craft\Plugin;
use RuntimeException;

/**
 * Queue job pushing a monitoring snapshot — dispatched by
 * `php craft mindtwo-monitoring/push --queue` or your own scheduling code.
 */
final class PushSnapshotJob extends BaseJob
{
    /**
     * @param  mixed  $queue
     */
    public function execute($queue): void
    {
        $plugin = Plugin::getInstance();

        if ($plugin === null) {
            throw new RuntimeException('The mindtwo-monitoring plugin is not loaded.');
        }

        $result = $plugin->pushSnapshot();

        if (! $result->success) {
            throw new RuntimeException('Monitoring push failed: '.($result->error ?? 'unknown error'));
        }
    }

    protected function defaultDescription(): string
    {
        return 'Pushing the monitoring snapshot';
    }
}
