<?php

declare(strict_types=1);

namespace Mindtwo\Monitoring\Craft\controllers;

use craft\web\Controller;
use Mindtwo\Monitoring\Craft\MonitorFactory;
use Mindtwo\Monitoring\Craft\Plugin;
use Mindtwo\Monitoring\Craft\Support\CraftApi;
use Mindtwo\Monitoring\Craft\Support\CraftConfigurationRepository;
use Mindtwo\Monitoring\Craft\Support\NativeCraftApi;
use Mindtwo\Monitoring\Http\PullRequestHandler;
use Mindtwo\Monitoring\Support\FixedWindowRateLimiter;
use Mindtwo\Monitoring\Transport\HmacSignatureVerifier;
use yii\web\Response;

/**
 * The signed pull endpoint GET /api/m2-monitoring: rate limited, IP
 * allow-listed, HMAC verified, with short-lived snapshot caching.
 */
final class PullController extends Controller
{
    public const CACHE_KEY = 'mindtwo-monitoring.snapshot';

    public function init(): void
    {
        parent::init();

        // Assigned here instead of redeclared, to stay compatible with both
        // the typed (Craft 5) and untyped (older) parent property definitions.
        $this->allowAnonymous = self::ALLOW_ANONYMOUS_LIVE | self::ALLOW_ANONYMOUS_OFFLINE;
        $this->enableCsrfValidation = false;
    }

    public function actionIndex(): Response
    {
        $craft = new NativeCraftApi;
        $config = new CraftConfigurationRepository($craft);

        if (! $config->routeEnabled()) {
            return $this->jsonResponse(404, ['message' => 'Not found.']);
        }

        $handler = new PullRequestHandler(
            $config,
            new HmacSignatureVerifier(max(0, $config->integer('signatureTolerance'))),
            new FixedWindowRateLimiter(
                static fn (string $key) => $craft->cacheGet($key),
                static function (string $key, $value, int $ttl) use ($craft): void {
                    $craft->cacheSet($key, $value, $ttl);
                },
                max(1, $config->integer('rateLimitPerMinute')),
                60
            )
        );

        $request = $this->request;

        [$status, $payload] = $handler->handle(
            (string) $request->getUserIP(),
            $this->requestHeaders(),
            (string) $request->getRawBody(),
            fn (): array => $this->cachedSnapshot($craft, $config)
        );

        return $this->jsonResponse($status, $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function cachedSnapshot(CraftApi $craft, CraftConfigurationRepository $config): array
    {
        $seconds = max(0, $config->integer('cacheSeconds'));

        if ($seconds > 0) {
            $cached = $craft->cacheGet(self::CACHE_KEY);

            if (is_array($cached) && $cached !== []) {
                /** @var array<string, mixed> $cached */
                return $cached;
            }
        }

        $plugin = Plugin::getInstance();

        $monitor = $plugin !== null ? $plugin->monitor() : MonitorFactory::make($craft);
        $payload = $monitor->snapshot()->toArray();

        if ($seconds > 0) {
            $craft->cacheSet(self::CACHE_KEY, $payload, $seconds);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function jsonResponse(int $status, array $payload): Response
    {
        $response = $this->asJson($payload);
        $response->setStatusCode($status);
        $response->getHeaders()->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function requestHeaders(): array
    {
        $headers = [];

        foreach ($this->request->getHeaders()->toArray() as $name => $values) {
            $first = is_array($values) ? reset($values) : $values;

            if (is_string($first)) {
                $headers[(string) $name] = $first;
            }
        }

        return $headers;
    }
}
