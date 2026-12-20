<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Diagnostics;

use Hostplane\TurnstileForWhmcs\Cloudflare\Api;
use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Log\EventStore;
use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\Security\ClientAddress;
use Hostplane\TurnstileForWhmcs\Verification\Outcome;
use Hostplane\TurnstileForWhmcs\Verification\Verifier;

/**
 * Examines the configuration and the recent results and reports what keeps the protection from
 * working well, with a recommendation for each finding.
 */
final class Inspector
{
    /** Forms that create an account, an order, a ticket or an e-mail; letting them through unverified invites abuse. */
    private const CREATING_FORMS = [
        FormRegistry::REGISTER,
        FormRegistry::CHECKOUT,
        FormRegistry::CONTACT,
        FormRegistry::TICKET,
        FormRegistry::PASSWORD_RESET,
    ];

    private const COVERAGE_DAYS = 7;

    /** Submissions without a token, with none passed, from which a form's widget is assumed not to render. */
    private const COVERAGE_MISSING_THRESHOLD = 10;

    public function __construct(
        private readonly Settings $settings,
        private readonly Platform $platform,
        private readonly FormRegistry $registry,
        private readonly Verifier $verifier,
        private readonly EventStore $events,
        private readonly ?Api $api,
    ) {
    }

    /**
     * @param string $connectionAddress address the web server sees the current request coming from (REMOTE_ADDR)
     * @param bool   $online            whether to run the checks that call Cloudflare
     * @return list<Check> the most urgent first
     */
    public function inspect(string $connectionAddress, bool $online = true): array
    {
        $checks = [
            $this->keys(),
            $this->testKeys(),
            $this->builtInCaptcha(),
            $this->systemUrl(),
            $this->hostnameCheck(),
            $this->visitorAddress($connectionAddress),
            $this->failOpen(),
            $this->lookupLimit(),
            $this->logging(),
            ...$this->coverage(),
        ];
        if ($online) {
            $checks[] = $this->secret();
            $checks[] = $this->cloudflareWidget();
        }
        $checks = array_values(array_filter($checks));
        usort($checks, static fn (Check $a, Check $b): int => $a->status->weight() <=> $b->status->weight());

        return $checks;
    }

    private function keys(): Check
    {
        if (!$this->settings->hasKeys()) {
            return new Check('keys', Status::Error, 'missing');
        }

        return $this->settings->bool('enabled')
            ? new Check('keys', Status::Ok, 'ok')
            : new Check('keys', Status::Warning, 'disabled');
    }

    private function testKeys(): ?Check
    {
        return preg_match('/^[123]x0{20}[A-F]{2}$/', $this->settings->string('site_key')) === 1
            ? new Check('test_keys', Status::Warning, 'in_use')
            : null;
    }

    private function secret(): ?Check
    {
        if (!$this->settings->hasKeys()) {
            return null;
        }
        $result = $this->verifier->probeSecret($this->settings->string('secret_key'));

        return match ($result->outcome) {
            Outcome::Passed => new Check('secret', Status::Ok, 'ok'),
            Outcome::Unavailable => new Check('secret', Status::Error, 'unreachable'),
            default => new Check('secret', Status::Error, 'rejected'),
        };
    }

    /** WHMCS's own CAPTCHA would ask the visitor a second time on the same forms. */
    private function builtInCaptcha(): Check
    {
        return $this->platform->configValue('CaptchaSetting') !== ''
            ? new Check('builtin_captcha', Status::Warning, 'enabled')
            : new Check('builtin_captcha', Status::Ok, 'ok');
    }

    private function systemUrl(): Check
    {
        return str_starts_with($this->platform->systemUrl(), 'https://')
            ? new Check('system_url', Status::Ok, 'ok')
            : new Check('system_url', Status::Warning, 'insecure');
    }

    private function hostnameCheck(): Check
    {
        return $this->settings->bool('verify_hostname')
            ? new Check('hostname', Status::Ok, 'ok', [implode(', ', $this->verifier->allowedHostnames())])
            : new Check('hostname', Status::Warning, 'disabled');
    }

    /**
     * Behind a reverse proxy the web server sees the proxy's address. Unless WHMCS trusts the
     * proxy, every visitor shares that address: the lookup limit and the address allowlist then
     * apply to all visitors at once.
     */
    private function visitorAddress(string $connectionAddress): Check
    {
        $resolved = $this->platform->remoteIp();
        if (ClientAddress::isInternal($resolved)) {
            return new Check('visitor_address', Status::Warning, 'internal', [$resolved]);
        }

        return new Check('visitor_address', Status::Ok, $resolved === $connectionAddress ? 'direct' : 'proxied', [$resolved]);
    }

    private function failOpen(): Check
    {
        $risky = array_values(array_intersect($this->settings->list('fail_open_forms'), self::CREATING_FORMS));

        return $risky !== []
            ? new Check('fail_open', Status::Warning, 'risky', [implode(', ', $risky)])
            : new Check('fail_open', Status::Ok, 'ok');
    }

    private function lookupLimit(): ?Check
    {
        $domainForms = [FormRegistry::DOMAIN_CHECK, FormRegistry::DOMAIN_TRANSFER];
        if (array_intersect($domainForms, $this->settings->list('forms')) === []) {
            return null;
        }

        return $this->settings->int('lookup_limit') === 0
            ? new Check('lookup_limit', Status::Info, 'unlimited')
            : new Check('lookup_limit', Status::Ok, 'ok', [$this->settings->int('lookup_limit'), $this->settings->int('lookup_window')]);
    }

    private function logging(): ?Check
    {
        return $this->settings->bool('log_events') ? null : new Check('logging', Status::Info, 'disabled');
    }

    /**
     * A protected form that only ever receives submissions without a token most likely shows no
     * widget: the theme's markup differs from the stock templates.
     *
     * @return list<Check>
     */
    private function coverage(): array
    {
        if (!$this->settings->isOperational() || !$this->settings->bool('log_events')) {
            return [];
        }
        $since = gmdate('Y-m-d', $this->platform->time() - self::COVERAGE_DAYS * 86400);
        $totals = $this->events->totals($since);
        $checks = [];
        foreach ($this->registry->protected() as $form) {
            $passed = $totals[$form->id][Outcome::Passed->value] ?? 0;
            $missing = $totals[$form->id][Outcome::Missing->value] ?? 0;
            if ($passed === 0 && $missing >= self::COVERAGE_MISSING_THRESHOLD) {
                $checks[] = new Check('coverage', Status::Warning, 'no_tokens', [$form->id, $missing, self::COVERAGE_DAYS]);
            }
        }

        return $checks;
    }

    private function cloudflareWidget(): Check
    {
        if ($this->api === null) {
            return new Check('cloudflare', Status::Info, 'not_connected');
        }
        try {
            $widgets = $this->api->listWidgets();
        } catch (\Throwable $exception) {
            return new Check('cloudflare', Status::Error, 'failed', [$exception->getMessage()]);
        }
        $host = strtolower((string) parse_url($this->platform->systemUrl(), PHP_URL_HOST));
        foreach ($widgets as $widget) {
            if ($widget->siteKey !== $this->settings->string('site_key')) {
                continue;
            }

            return $widget->covers($host)
                ? new Check('cloudflare', Status::Ok, 'ok', [$widget->name, $widget->mode])
                : new Check('cloudflare', Status::Error, 'hostname_missing', [$widget->name, $host]);
        }

        return new Check('cloudflare', Status::Info, 'widget_elsewhere');
    }
}
