<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\console\controllers;

use craft\console\Controller;
use Mindtwo\Monitoring\Contracts\Collector;
use Mindtwo\Monitoring\Contracts\ExplainsSupport;
use Mindtwo\Monitoring\Craft\Plugin;
use Throwable;
use yii\console\ExitCode;
use yii\console\widgets\Table;

/**
 * `php craft mindtwo-monitoring/collectors` — list the registered collectors
 * and whether they are supported on this host, mirroring
 * `monitoring:collectors` from the Laravel plugin.
 */
final class CollectorsController extends Controller
{
    /**
     * Lists the registered monitoring collectors and their support status.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if ($plugin === null) {
            $this->stderr("The mindtwo-monitoring plugin is not loaded.\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $rows = [];

        foreach ($plugin->monitor()->collectors() as $key => $collector) {
            try {
                $supported = $collector->supported();
            } catch (Throwable $exception) {
                $rows[] = [$key, get_class($collector), 'error', $exception->getMessage()];

                continue;
            }

            $rows[] = [
                $key,
                get_class($collector),
                $supported ? 'yes' : 'no',
                $supported ? '' : (string) $this->reason($collector),
            ];
        }

        $this->stdout(Table::widget([
            'headers' => ['Key', 'Collector', 'Supported', 'Reason'],
            'rows' => $rows,
        ]));

        return ExitCode::OK;
    }

    private function reason(Collector $collector): ?string
    {
        try {
            return $collector instanceof ExplainsSupport ? $collector->unsupportedReason() : null;
        } catch (Throwable $exception) {
            return null;
        }
    }
}
