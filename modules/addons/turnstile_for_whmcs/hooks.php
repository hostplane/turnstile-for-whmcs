<?php

/**
 * Hooks of Turnstile for WHMCS.
 *
 * The request guard does not wait for a hook point: it runs while WHMCS loads this file, which is
 * before WHMCS handles the request, so a refused submission never reaches the code behind a form.
 */

declare(strict_types=1);

use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Module;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli' && !defined('ADMINAREA')) {
    Module::container()->guard()->handle(Request::fromGlobals());
}

add_hook('ClientAreaHeadOutput', 1, static function (array $vars): string {
    return Module::container()->widgetRenderer()->head();
});

add_hook('ClientAreaFooterOutput', 1, static function (array $vars): string {
    return Module::container()->widgetRenderer()->footer($vars, $_GET);
});

add_hook('DailyCronJob', 1, static function (): void {
    Module::container()->eventLog()->prune();
});
