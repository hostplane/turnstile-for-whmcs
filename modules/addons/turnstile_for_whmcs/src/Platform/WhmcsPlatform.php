<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Platform;

use WHMCS\Config\Setting;
use WHMCS\Session;

final class WhmcsPlatform implements Platform
{
    public function systemUrl(): string
    {
        return rtrim((string) \App::getSystemURL(), '/');
    }

    public function remoteIp(): string
    {
        $ip = is_callable([\App::class, 'getRemoteIp']) ? (string) \App::getRemoteIp() : '';

        return $ip !== '' ? $ip : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public function sessionGet(string $key): mixed
    {
        return Session::get($key);
    }

    public function sessionSet(string $key, mixed $value): void
    {
        Session::set($key, $value);
    }

    public function adminId(): int
    {
        return (int) Session::get('adminid');
    }

    public function clientId(): int
    {
        return (int) Session::get('uid');
    }

    public function configValue(string $name): string
    {
        return (string) Setting::getValue($name);
    }

    public function language(): string
    {
        $language = (string) Session::get('Language');
        if ($language === '') {
            $language = $this->configValue('Language');
        }

        return strtolower($language) ?: 'english';
    }

    public function translate(string $key): ?string
    {
        if (!class_exists(\Lang::class)) {
            return null;
        }
        $text = (string) \Lang::trans($key);

        return $text === '' || $text === $key ? null : $text;
    }

    public function logActivity(string $message): void
    {
        logActivity($message);
    }

    public function encrypt(string $value): string
    {
        return (string) encrypt($value);
    }

    public function decrypt(string $value): string
    {
        return (string) decrypt($value);
    }

    public function cookie(string $name): string
    {
        $value = $_COOKIE[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    public function setCookie(string $name, string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie($name, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => str_starts_with($this->systemUrl(), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function time(): int
    {
        return time();
    }
}
