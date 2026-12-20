<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Admin;

/**
 * Layout of the settings page: which settings appear in which section and with which control.
 * Labels and help texts are the language keys "setting.<name>.label" and "setting.<name>.help".
 */
final class SettingsLayout
{
    public const TOGGLE = 'toggle';
    public const TEXT = 'text';
    public const PASSWORD = 'password';
    public const NUMBER = 'number';
    public const TEXTAREA = 'textarea';
    public const SELECT = 'select';
    public const FORMS = 'forms';

    /** @var array<string, array<string, string>> control by setting, grouped by section */
    public const SECTIONS = [
        'general' => [
            'enabled' => self::TOGGLE,
            'site_key' => self::TEXT,
            'secret_key' => self::PASSWORD,
            'hostnames' => self::TEXTAREA,
            'verify_hostname' => self::TOGGLE,
            'verify_action' => self::TOGGLE,
        ],
        'widget' => [
            'widget_theme' => self::SELECT,
            'widget_size' => self::SELECT,
            'widget_appearance' => self::SELECT,
            'background_appearance' => self::SELECT,
            'widget_language' => self::SELECT,
            'widget_alignment' => self::SELECT,
        ],
        'behaviour' => [
            'exempt_admins' => self::TOGGLE,
            'exempt_clients' => self::TOGGLE,
            'ip_allowlist' => self::TEXTAREA,
            'fail_open_forms' => self::FORMS,
            'verify_timeout' => self::NUMBER,
            'send_remote_ip' => self::TOGGLE,
            'background_session_ttl' => self::NUMBER,
        ],
        'limits' => [
            'lookup_limit' => self::NUMBER,
            'lookup_window' => self::NUMBER,
        ],
        'logging' => [
            'log_events' => self::TOGGLE,
            'log_store_ip' => self::TOGGLE,
            'log_activity' => self::TOGGLE,
            'log_hourly_cap' => self::NUMBER,
            'log_retention_days' => self::NUMBER,
        ],
        'maintenance' => [
            'purge_on_deactivate' => self::TOGGLE,
        ],
    ];

    /** @return array<string, string> control by setting, all sections */
    public static function controls(): array
    {
        return array_merge(...array_values(self::SECTIONS));
    }
}
