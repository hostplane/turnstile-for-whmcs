<?php

/**
 * Class loader for the Hostplane\TurnstileForWhmcs namespace (src/ directory).
 *
 * The module ships without Composer dependencies, so it registers its own PSR-4 loader.
 */

declare(strict_types=1);

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Hostplane\\TurnstileForWhmcs\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
