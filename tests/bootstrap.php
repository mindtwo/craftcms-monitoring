<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

/*
 * Craft 5.10 ships implicitly-nullable parameters that PHP 8.4 deprecates at
 * class-compile time. The architecture tests walk every symbol our source
 * references, which would lazily compile those Craft classes mid-test and
 * surface vendor noise as test deprecations. Pre-compiling them here — before
 * PHPUnit's error handler is active, with engine deprecations masked — keeps
 * the report clean. Remove once Craft ships explicit nullable types.
 */
$previousLevel = error_reporting(E_ALL & ~E_DEPRECATED);

foreach ([
    Craft::class,
    craft\base\Model::class,
    craft\base\Plugin::class,
    craft\console\Application::class,
    craft\console\Controller::class,
    craft\events\RegisterUrlRulesEvent::class,
    craft\helpers\App::class,
    craft\helpers\Queue::class,
    craft\queue\BaseJob::class,
    craft\web\Application::class,
    craft\web\Controller::class,
    craft\web\UrlManager::class,
    yii\base\Event::class,
    yii\console\ExitCode::class,
    yii\web\Response::class,
] as $class) {
    class_exists($class);
}

error_reporting($previousLevel);
