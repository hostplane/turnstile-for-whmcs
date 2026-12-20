<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Platform\Platform;

final class FakePlatform implements Platform
{
    public string $systemUrl = 'https://billing.example.com';
    public string $remoteIp = '203.0.113.10';
    public int $adminId = 0;
    public int $clientId = 0;
    public string $language = 'english';
    public int $time = 1_800_000_000;

    /** @var array<string, mixed> */
    public array $session = [];

    /** @var array<string, string> */
    public array $cookies = [];

    /** @var array<string, string> */
    public array $config = [];

    /** @var array<string, string> */
    public array $translations = [];

    /** @var list<string> */
    public array $activity = [];

    public function systemUrl(): string
    {
        return $this->systemUrl;
    }

    public function remoteIp(): string
    {
        return $this->remoteIp;
    }

    public function sessionGet(string $key): mixed
    {
        return $this->session[$key] ?? '';
    }

    public function sessionSet(string $key, mixed $value): void
    {
        $this->session[$key] = $value;
    }

    public function adminId(): int
    {
        return $this->adminId;
    }

    public function clientId(): int
    {
        return $this->clientId;
    }

    public function configValue(string $name): string
    {
        return $this->config[$name] ?? '';
    }

    public function language(): string
    {
        return $this->language;
    }

    public function translate(string $key): ?string
    {
        return $this->translations[$key] ?? null;
    }

    public function logActivity(string $message): void
    {
        $this->activity[] = $message;
    }

    public function encrypt(string $value): string
    {
        return 'enc:' . strrev($value);
    }

    public function decrypt(string $value): string
    {
        return strrev(substr($value, 4));
    }

    public function cookie(string $name): string
    {
        return $this->cookies[$name] ?? '';
    }

    public function setCookie(string $name, string $value, int $expires): void
    {
        $this->cookies[$name] = $value;
    }

    public function time(): int
    {
        return $this->time;
    }
}
