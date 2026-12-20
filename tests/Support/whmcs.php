<?php

/**
 * Minimal stand-ins for the WHMCS classes and functions the module calls, for the tests and the
 * static analysis. They describe signatures; the tests replace the platform with fakes.
 */

declare(strict_types=1);

namespace WHMCS\Database {

    class Capsule extends \Illuminate\Database\Capsule\Manager
    {
    }
}

namespace WHMCS {

    class Session
    {
        public static function get(string $key): mixed
        {
            return $_SESSION[$key] ?? '';
        }

        public static function set(string $key, mixed $value): void
        {
            $_SESSION[$key] = $value;
        }
    }

    class TransientData
    {
        /** @var array<string, string> */
        private array $values = [];

        private static ?self $instance = null;

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        public function retrieve(string $name): mixed
        {
            return $this->values[$name] ?? null;
        }

        public function store(string $name, string $data, int $lifetime = 300): bool
        {
            $this->values[$name] = $data;

            return true;
        }
    }
}

namespace WHMCS\Config {

    class Setting
    {
        public static function getValue(string $name): mixed
        {
            return '';
        }
    }
}

namespace {

    if (!defined('WHMCS')) {
        define('WHMCS', true);
    }

    class App
    {
        public static function getSystemURL(): string
        {
            return 'https://billing.example.com/';
        }

        public static function getRemoteIp(): string
        {
            return '203.0.113.10';
        }
    }

    class Lang
    {
        public static function trans(string $key): string
        {
            return $key;
        }
    }

    function logActivity(string $message): void
    {
    }

    function encrypt(string $value): string
    {
        return base64_encode($value);
    }

    function decrypt(string $value): string
    {
        return (string) base64_decode($value, true);
    }

    function generate_token(string $type = 'form'): string
    {
        return 'token';
    }

    function check_token(string $namespace = 'WHMCS.default'): bool
    {
        return true;
    }

    /** @param callable(array<string, mixed>): mixed $callback */
    function add_hook(string $hookPoint, int $priority, callable $callback): void
    {
    }
}
