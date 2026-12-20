<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs;

use Hostplane\TurnstileForWhmcs\Cloudflare\Api;
use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Diagnostics\Inspector;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Http\ClientAreaResponder;
use Hostplane\TurnstileForWhmcs\Http\CurlHttpClient;
use Hostplane\TurnstileForWhmcs\Http\FormMatcher;
use Hostplane\TurnstileForWhmcs\Http\HttpClient;
use Hostplane\TurnstileForWhmcs\I18n\Translator;
use Hostplane\TurnstileForWhmcs\Log\DatabaseEventStore;
use Hostplane\TurnstileForWhmcs\Log\EventLog;
use Hostplane\TurnstileForWhmcs\Log\EventStore;
use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\Platform\WhmcsPlatform;
use Hostplane\TurnstileForWhmcs\RateLimit\FixedWindowLimiter;
use Hostplane\TurnstileForWhmcs\Storage\DatabaseSettingsStore;
use Hostplane\TurnstileForWhmcs\Storage\KeyValueStore;
use Hostplane\TurnstileForWhmcs\Storage\TransientKeyValueStore;
use Hostplane\TurnstileForWhmcs\Verification\Verifier;
use Hostplane\TurnstileForWhmcs\Widget\WidgetRenderer;

/**
 * Builds the services of the module once per request.
 */
final class Container
{
    /**
     * @param array<string, object> $services services that replace the default ones, by the name of their accessor
     */
    public function __construct(private array $services = [])
    {
    }

    public function platform(): Platform
    {
        return $this->once(__FUNCTION__, static fn (): Platform => new WhmcsPlatform());
    }

    public function settings(): Settings
    {
        return $this->once(__FUNCTION__, fn (): Settings => new Settings(new DatabaseSettingsStore(), $this->platform()));
    }

    public function http(): HttpClient
    {
        return $this->once(__FUNCTION__, static fn (): HttpClient => new CurlHttpClient());
    }

    public function store(): KeyValueStore
    {
        return $this->once(__FUNCTION__, static fn (): KeyValueStore => new TransientKeyValueStore());
    }

    public function events(): EventStore
    {
        return $this->once(__FUNCTION__, static fn (): EventStore => new DatabaseEventStore());
    }

    public function translator(): Translator
    {
        return $this->once(__FUNCTION__, fn (): Translator => new Translator($this->platform(), Module::path('lang')));
    }

    public function registry(): FormRegistry
    {
        return $this->once(__FUNCTION__, fn (): FormRegistry => new FormRegistry($this->settings()));
    }

    public function matcher(): FormMatcher
    {
        return $this->once(__FUNCTION__, fn (): FormMatcher => new FormMatcher(
            $this->registry(),
            rtrim((string) parse_url($this->platform()->systemUrl(), PHP_URL_PATH), '/'),
        ));
    }

    public function limiter(): FixedWindowLimiter
    {
        return $this->once(__FUNCTION__, fn (): FixedWindowLimiter => new FixedWindowLimiter($this->store(), $this->platform()));
    }

    public function verifier(): Verifier
    {
        return $this->once(__FUNCTION__, fn (): Verifier => new Verifier(
            $this->settings(),
            $this->platform(),
            $this->http(),
            $this->store(),
        ));
    }

    public function eventLog(): EventLog
    {
        return $this->once(__FUNCTION__, fn (): EventLog => new EventLog(
            $this->settings(),
            $this->platform(),
            $this->events(),
            $this->limiter(),
        ));
    }

    public function guard(): Guard
    {
        return $this->once(__FUNCTION__, fn (): Guard => new Guard(
            $this->settings(),
            $this->platform(),
            $this->registry(),
            $this->matcher(),
            $this->verifier(),
            $this->limiter(),
            $this->eventLog(),
            $this->translator(),
            new ClientAreaResponder($this->platform()),
        ));
    }

    public function widgetRenderer(): WidgetRenderer
    {
        return $this->once(__FUNCTION__, fn (): WidgetRenderer => new WidgetRenderer(
            $this->settings(),
            $this->registry(),
            $this->guard(),
            $this->translator(),
        ));
    }

    /** Cloudflare API client, null while no account is connected. */
    public function cloudflare(): ?Api
    {
        $settings = $this->settings();
        if ($settings->string('cf_account_id') === '' || $settings->string('cf_api_token') === '') {
            return null;
        }

        return new Api($this->http(), $settings->string('cf_account_id'), $settings->string('cf_api_token'));
    }

    public function inspector(): Inspector
    {
        return new Inspector(
            $this->settings(),
            $this->platform(),
            $this->registry(),
            $this->verifier(),
            $this->events(),
            $this->cloudflare(),
        );
    }

    /**
     * @template T of object
     * @param callable(): T $factory
     * @return T
     */
    private function once(string $name, callable $factory): object
    {
        return $this->services[$name] ??= $factory();
    }
}
