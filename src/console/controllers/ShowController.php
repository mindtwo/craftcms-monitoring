<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\console\controllers;

use craft\console\Controller;
use Mindtwo\Monitoring\Craft\Plugin;
use Mindtwo\Monitoring\Craft\Support\SnapshotSummary;
use yii\console\ExitCode;
use yii\console\widgets\Table;

/**
 * `php craft mindtwo-monitoring/show` — collect and display the snapshot for
 * local inspection, mirroring `monitoring:show` from the Laravel plugin.
 */
final class ShowController extends Controller
{
    /** @var bool Output the full snapshot as JSON */
    public bool $json = false;

    /**
     * @param  string  $actionID
     * @return array<int, string>
     */
    public function options($actionID): array
    {
        $options = parent::options($actionID);
        $options[] = 'json';

        return $options;
    }

    /**
     * Collects and displays the monitoring snapshot for this installation.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if ($plugin === null) {
            $this->stderr("The mindtwo-monitoring plugin is not loaded.\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $snapshot = $plugin->monitor()->snapshot();

        if ($this->json) {
            $this->stdout($snapshot->toJson(JSON_PRETTY_PRINT).PHP_EOL);

            return ExitCode::OK;
        }

        $this->stdout(Table::widget([
            'headers' => ['Metric', 'Status', 'Details'],
            'rows' => SnapshotSummary::rows($snapshot),
        ]));

        $this->stdout(sprintf(
            "Collected at %s for environment %s. Use --json for the full payload.\n",
            $snapshot->collectedAt,
            $snapshot->environment
        ));

        return ExitCode::OK;
    }
}
