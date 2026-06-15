<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use Mindtwo\Monitoring\Craft\Support\NativeCraftApi;
use Mindtwo\Monitoring\Data\TransportResult;
use Mindtwo\Monitoring\Monitor;
use yii\base\Event;

/**
 * Craft glue: registers the pull route and exposes the lazily built Monitor.
 * All decision logic lives in the unit-tested support classes.
 */
final class Plugin extends BasePlugin
{
    public const ROUTE = 'api/m2-monitoring';

    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = true;

    private ?Monitor $monitor = null;

    public function init(): void
    {
        parent::init();

        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            static function (RegisterUrlRulesEvent $event): void {
                $event->rules['GET '.self::ROUTE] = 'mindtwo-monitoring/pull/index';
            }
        );
    }

    public function monitor(): Monitor
    {
        return $this->monitor ??= MonitorFactory::make(new NativeCraftApi);
    }

    public function pushSnapshot(): TransportResult
    {
        return $this->monitor()->push();
    }

    protected function createSettingsModel(): Model
    {
        return new models\Settings;
    }

    protected function settingsHtml(): ?string
    {
        $app = Craft::$app;

        if (! $app instanceof \craft\web\Application) {
            return null;
        }

        return $app->getView()->renderTemplate('mindtwo-monitoring/_settings', [
            'settings' => $this->getSettings(),
        ]);
    }
}
