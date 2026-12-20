<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Config;

use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\Storage\SettingsStore;

/**
 * Typed access to the module settings. Every setting is declared in DEFINITIONS with its type and
 * default; values read from the store or submitted in the admin area are normalised against it.
 */
final class Settings
{
    public const TYPE_BOOL = 'bool';
    public const TYPE_INT = 'int';
    public const TYPE_STRING = 'string';
    public const TYPE_ENUM = 'enum';
    public const TYPE_LIST = 'list';
    public const TYPE_SECRET = 'secret';
    public const TYPE_JSON = 'json';

    /** @var array<string, array{type: string, default: mixed, min?: int, max?: int, options?: list<string>}> */
    public const DEFINITIONS = [
        'enabled' => ['type' => self::TYPE_BOOL, 'default' => true],
        'site_key' => ['type' => self::TYPE_STRING, 'default' => ''],
        'secret_key' => ['type' => self::TYPE_SECRET, 'default' => ''],
        'hostnames' => ['type' => self::TYPE_LIST, 'default' => []],
        'verify_hostname' => ['type' => self::TYPE_BOOL, 'default' => true],
        'verify_action' => ['type' => self::TYPE_BOOL, 'default' => true],

        'forms' => [
            'type' => self::TYPE_LIST,
            'default' => [
                'login', 'register', 'password_reset', 'checkout', 'contact', 'ticket', 'domain_check', 'domain_transfer',
            ],
        ],
        'custom_forms' => ['type' => self::TYPE_JSON, 'default' => []],
        'selector_overrides' => ['type' => self::TYPE_JSON, 'default' => []],

        'widget_theme' => ['type' => self::TYPE_ENUM, 'default' => 'auto', 'options' => ['auto', 'light', 'dark']],
        'widget_size' => ['type' => self::TYPE_ENUM, 'default' => 'normal', 'options' => ['normal', 'flexible', 'compact']],
        'widget_appearance' => ['type' => self::TYPE_ENUM, 'default' => 'always', 'options' => ['always', 'interaction-only']],
        'background_appearance' => [
            'type' => self::TYPE_ENUM,
            'default' => 'interaction-only',
            'options' => ['always', 'interaction-only'],
        ],
        'widget_language' => ['type' => self::TYPE_ENUM, 'default' => 'client', 'options' => ['client', 'browser']],
        'widget_alignment' => ['type' => self::TYPE_ENUM, 'default' => 'auto', 'options' => ['auto', 'start', 'center', 'end']],

        'exempt_admins' => ['type' => self::TYPE_BOOL, 'default' => true],
        'exempt_clients' => ['type' => self::TYPE_BOOL, 'default' => false],
        'ip_allowlist' => ['type' => self::TYPE_LIST, 'default' => []],
        'fail_open_forms' => ['type' => self::TYPE_LIST, 'default' => ['login']],
        'verify_timeout' => ['type' => self::TYPE_INT, 'default' => 5, 'min' => 2, 'max' => 15],
        'send_remote_ip' => ['type' => self::TYPE_BOOL, 'default' => true],
        'background_session_ttl' => ['type' => self::TYPE_INT, 'default' => 1800, 'min' => 60, 'max' => 86400],

        'lookup_limit' => ['type' => self::TYPE_INT, 'default' => 60, 'min' => 0, 'max' => 100000],
        'lookup_window' => ['type' => self::TYPE_INT, 'default' => 300, 'min' => 10, 'max' => 86400],

        'log_events' => ['type' => self::TYPE_BOOL, 'default' => true],
        'log_store_ip' => ['type' => self::TYPE_BOOL, 'default' => true],
        'log_activity' => ['type' => self::TYPE_BOOL, 'default' => false],
        'log_hourly_cap' => ['type' => self::TYPE_INT, 'default' => 120, 'min' => 0, 'max' => 10000],
        'log_retention_days' => ['type' => self::TYPE_INT, 'default' => 30, 'min' => 1, 'max' => 365],

        'cf_account_id' => ['type' => self::TYPE_STRING, 'default' => ''],
        'cf_api_token' => ['type' => self::TYPE_SECRET, 'default' => ''],

        'purge_on_deactivate' => ['type' => self::TYPE_BOOL, 'default' => false],
    ];

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(private readonly SettingsStore $store, private readonly Platform $platform)
    {
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public function string(string $key): string
    {
        return (string) $this->get($key);
    }

    /** @return list<string> */
    public function list(string $key): array
    {
        return array_values((array) $this->get($key));
    }

    /** @return array<int|string, mixed> */
    public function json(string $key): array
    {
        return (array) $this->get($key);
    }

    public function get(string $key): mixed
    {
        if (!isset(self::DEFINITIONS[$key])) {
            throw new \InvalidArgumentException('Unknown setting: ' . $key);
        }

        return $this->values()[$key];
    }

    /** Whether both keys are set, which is the precondition for protecting any form. */
    public function hasKeys(): bool
    {
        return $this->string('site_key') !== '' && $this->string('secret_key') !== '';
    }

    public function isOperational(): bool
    {
        return $this->bool('enabled') && $this->hasKeys();
    }

    /**
     * Stores the given settings; keys that are not passed keep their value.
     *
     * @param array<string, mixed> $input raw values, for example from the settings form
     */
    public function update(array $input): void
    {
        $stored = [];
        foreach ($input as $key => $raw) {
            if (!isset(self::DEFINITIONS[$key])) {
                continue;
            }
            $stored[$key] = $this->serialize($key, $this->normalize($key, $raw));
        }
        if ($stored !== []) {
            $this->store->save($stored);
            $this->values = null;
        }
    }

    /** @return array<string, mixed> */
    private function values(): array
    {
        if ($this->values === null) {
            $stored = $this->store->all();
            $this->values = [];
            foreach (self::DEFINITIONS as $key => $definition) {
                $this->values[$key] = array_key_exists($key, $stored)
                    ? $this->unserialize($key, $stored[$key])
                    : $definition['default'];
            }
        }

        return $this->values;
    }

    private function normalize(string $key, mixed $raw): mixed
    {
        $definition = self::DEFINITIONS[$key];
        switch ($definition['type']) {
            case self::TYPE_BOOL:
                return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            case self::TYPE_INT:
                $value = is_numeric($raw) ? (int) $raw : (int) $definition['default'];

                return max($definition['min'] ?? PHP_INT_MIN, min($definition['max'] ?? PHP_INT_MAX, $value));
            case self::TYPE_ENUM:
                $value = is_scalar($raw) ? (string) $raw : '';

                return in_array($value, $definition['options'] ?? [], true) ? $value : $definition['default'];
            case self::TYPE_LIST:
                $items = is_array($raw) ? $raw : (preg_split('/[\s,]+/', (string) $raw) ?: []);
                $items = array_map(static fn ($item): string => strtolower(trim((string) $item)), $items);

                return array_values(array_unique(array_filter($items, static fn (string $item): bool => $item !== '')));
            case self::TYPE_JSON:
                return is_array($raw) ? $raw : [];
            default:
                return is_scalar($raw) ? trim((string) $raw) : '';
        }
    }

    private function serialize(string $key, mixed $value): string
    {
        return match (self::DEFINITIONS[$key]['type']) {
            self::TYPE_BOOL => $value ? '1' : '0',
            self::TYPE_LIST, self::TYPE_JSON => (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            self::TYPE_SECRET => $value === '' ? '' : $this->platform->encrypt((string) $value),
            default => (string) $value,
        };
    }

    private function unserialize(string $key, string $stored): mixed
    {
        $definition = self::DEFINITIONS[$key];
        switch ($definition['type']) {
            case self::TYPE_LIST:
            case self::TYPE_JSON:
                $decoded = json_decode($stored, true);

                return is_array($decoded) ? $decoded : $definition['default'];
            case self::TYPE_SECRET:
                return $stored === '' ? '' : $this->platform->decrypt($stored);
            default:
                return $this->normalize($key, $stored);
        }
    }
}
