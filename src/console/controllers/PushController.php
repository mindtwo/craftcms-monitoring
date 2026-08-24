<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\console\controllers;

use craft\console\Controller;
use craft\helpers\Queue;
use Mindtwo\Monitoring\Craft\jobs\PushSnapshotJob;
use Mindtwo\Monitoring\Craft\Plugin;
use yii\console\ExitCode;

/**
 * `php craft mindtwo-monitoring/push` — build and deliver a snapshot. Wire it
 * to cron for the spec'd scheduled push, or use --queue to run it on the
 * Craft queue.
 */
final class PushController extends Controller
{
    /** @var bool Print the snapshot payload instead of sending it */
    public bool $dryRun = false;

    /** @var bool With --dry-run, print compact instead of pretty JSON */
    public bool $compact = false;

    /** @var bool Dispatch the push to the queue instead of running inline */
    public bool $queue = false;

    /**
     * @param  string  $actionID
     * @return array<int, string>
     */
    public function options($actionID): array
    {
        $options = parent::options($actionID);
        $options[] = 'dryRun';
        $options[] = 'compact';
        $options[] = 'queue';

        return $options;
    }

    /**
     * Builds a monitoring snapshot and pushes it to the configured endpoint.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if ($plugin === null) {
            $this->stderr("The mindtwo-monitoring plugin is not loaded.\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        if ($this->dryRun) {
            $this->stdout($plugin->monitor()->snapshot()->toJson($this->compact ? 0 : JSON_PRETTY_PRINT).PHP_EOL);

            return ExitCode::OK;
        }

        if ($this->queue) {
            Queue::push(new PushSnapshotJob);
            $this->stdout("Monitoring push queued.\n");

            return ExitCode::OK;
        }

        $result = $plugin->pushSnapshot();

        if ($result->success) {
            $this->stdout(sprintf("Monitoring snapshot delivered (HTTP %s).\n", $result->statusCode ?? 'n/a'));

            return ExitCode::OK;
        }

        $this->stderr('Monitoring snapshot could not be delivered: '.($result->error ?? 'unknown error').PHP_EOL);

        return ExitCode::UNSPECIFIED_ERROR;
    }
}
