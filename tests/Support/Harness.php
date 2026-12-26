<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Guard;
use Hostplane\TurnstileForWhmcs\Http\FormMatcher;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\I18n\Translator;
use Hostplane\TurnstileForWhmcs\Log\EventLog;
use Hostplane\TurnstileForWhmcs\RateLimit\FixedWindowLimiter;
use Hostplane\TurnstileForWhmcs\Verification\Verifier;
use Hostplane\TurnstileForWhmcs\Widget\WidgetRenderer;

/**
 * The module's services wired to fakes, with the widget keys set.
 */
final class Harness
{
    public readonly FakePlatform $platform;
    public readonly FakeHttpClient $http;
    public readonly MemorySettingsStore $settingsStore;
    public readonly MemoryKeyValueStore $store;
    public readonly MemoryEventStore $events;
    public readonly Settings $settings;
    public readonly FormRegistry $registry;
    public readonly Verifier $verifier;
    public readonly FixedWindowLimiter $limiter;
    public readonly EventLog $log;
    public readonly Translator $translator;
    public readonly Guard $guard;
    public readonly WidgetRenderer $renderer;

    /** @param array<string, mixed> $settings settings on top of the widget keys */
    public function __construct(array $settings = [])
    {
        $this->platform = new FakePlatform();
        $this->http = new FakeHttpClient();
        $this->settingsStore = new MemorySettingsStore();
        $this->store = new MemoryKeyValueStore();
        $this->events = new MemoryEventStore();
        $this->settings = new Settings($this->settingsStore, $this->platform);
        $this->settings->update($settings + ['site_key' => 'site', 'secret_key' => 'secret']);
        $this->registry = new FormRegistry($this->settings);
        $this->verifier = new Verifier($this->settings, $this->platform, $this->http, $this->store);
        $this->limiter = new FixedWindowLimiter($this->store, $this->platform);
        $this->log = new EventLog($this->settings, $this->platform, $this->events, $this->limiter);
        $this->translator = new Translator($this->platform, dirname(__DIR__, 2) . '/modules/addons/turnstile_for_whmcs/lang');
        $this->guard = new Guard(
            $this->settings,
            $this->platform,
            $this->registry,
            new FormMatcher($this->registry),
            $this->verifier,
            $this->limiter,
            $this->log,
            $this->translator,
            new RecordingResponder(),
        );
        $this->renderer = new WidgetRenderer($this->settings, $this->registry, $this->guard, $this->translator);
    }

    /** Queues Cloudflare's answer to a valid token of the given form action. */
    public function cloudflareAccepts(string $action): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com', 'action' => $action]);
    }

    /** Queues Cloudflare's answer to the request that finds out whether it can be reached. */
    public function cloudflareIsReachable(): void
    {
        $this->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, mixed> $server
     */
    public static function post(string $uri, array $body = [], string $script = '/index.php', array $server = []): Request
    {
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

        return new Request(
            $server + ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $uri, 'SCRIPT_NAME' => $script],
            $query,
            $body,
            $query + $body,
        );
    }
}
