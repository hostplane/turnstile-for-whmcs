<?php

/**
 * Turnstile for WHMCS
 *
 * Protects the public client area forms with Cloudflare Turnstile and limits domain lookups per
 * visitor. Settings, the Cloudflare connection, diagnostics and the log are on the module's page
 * under Addons > Turnstile for WHMCS.
 *
 * @copyright Hostplane Domain Cloud Service GmbH
 * @license   MIT
 * @link      https://github.com/hostplane/turnstile-for-whmcs
 */

declare(strict_types=1);

use Hostplane\TurnstileForWhmcs\Admin\Controller;
use Hostplane\TurnstileForWhmcs\Module;
use Hostplane\TurnstileForWhmcs\Storage\Schema;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/bootstrap.php';

/** @return array<string, mixed> */
function turnstile_for_whmcs_config(): array
{
    return [
        'name' => Module::TITLE,
        'description' => 'Cloudflare Turnstile on the login, registration, password reset, checkout, contact, '
            . 'ticket and domain search forms, with a domain lookup limit, diagnostics and a log.',
        'author' => '<a href="https://www.hostplane.com/" target="_blank" rel="noopener">Hostplane</a>',
        'language' => 'english',
        'version' => Module::VERSION,
        'fields' => [],
    ];
}

/** @return array{status: string, description: string} */
function turnstile_for_whmcs_activate(): array
{
    try {
        Schema::install();
    } catch (\Throwable $exception) {
        return ['status' => 'error', 'description' => 'The module tables could not be created: ' . $exception->getMessage()];
    }

    return [
        'status' => 'success',
        'description' => 'Turnstile for WHMCS is active. Grant your administrator role access below, '
            . 'then enter the widget keys under Addons > Turnstile for WHMCS.',
    ];
}

/** @return array{status: string, description: string} */
function turnstile_for_whmcs_deactivate(): array
{
    try {
        if (Module::container()->settings()->bool('purge_on_deactivate')) {
            Schema::uninstall();

            return ['status' => 'success', 'description' => 'Turnstile for WHMCS is inactive and its data was removed.'];
        }
    } catch (\Throwable $exception) {
        return ['status' => 'error', 'description' => 'The module data could not be removed: ' . $exception->getMessage()];
    }

    return [
        'status' => 'success',
        'description' => 'Turnstile for WHMCS is inactive; the forms are no longer protected. Settings and log were kept.',
    ];
}

/** @param array<string, mixed> $vars */
function turnstile_for_whmcs_upgrade(array $vars): void
{
    // Creates tables added since the installed version; existing tables are left as they are.
    Schema::install();
}

/** @param array<string, mixed> $vars */
function turnstile_for_whmcs_output(array $vars): void
{
    echo (new Controller(Module::container(), $vars))->handle($_GET, $_POST, $_SERVER);
}
