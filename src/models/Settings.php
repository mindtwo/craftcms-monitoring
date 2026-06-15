<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\models;

use craft\base\Model;
use craft\helpers\App;

/**
 * Control panel settings. The credential fields support Craft-style env
 * placeholders ("$MONITORING_SECRET"), which toConfigArray() resolves for
 * runtime use — the control panel never needs to hold the literal secret.
 */
final class Settings extends Model
{
    public bool $enabled = true;

    public string $projectKey = '';

    public string $secret = '';

    public string $endpoint = '';

    public string $ipAllowList = '';

    public bool $routeEnabled = true;

    public int $cacheSeconds = 300;

    public int $rateLimitPerMinute = 10;

    public int $signatureTolerance = 300;

    public int $timeout = 15;

    /**
     * @return array<int, mixed>
     */
    protected function defineRules(): array
    {
        return [
            [['projectKey', 'secret', 'endpoint', 'ipAllowList'], 'string'],
            [['enabled', 'routeEnabled'], 'boolean'],
            [['cacheSeconds', 'rateLimitPerMinute', 'signatureTolerance', 'timeout'], 'integer', 'min' => 0],
        ];
    }

    /**
     * Settings with env placeholders resolved, as consumed by the
     * CraftConfigurationRepository.
     *
     * @return array<string, mixed>
     */
    public function toConfigArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'projectKey' => (string) App::parseEnv($this->projectKey),
            'secret' => (string) App::parseEnv($this->secret),
            'endpoint' => (string) App::parseEnv($this->endpoint),
            'ipAllowList' => $this->ipAllowList,
            'routeEnabled' => $this->routeEnabled,
            'cacheSeconds' => $this->cacheSeconds,
            'rateLimitPerMinute' => $this->rateLimitPerMinute,
            'signatureTolerance' => $this->signatureTolerance,
            'timeout' => $this->timeout,
        ];
    }
}
