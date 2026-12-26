<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Form\ProtectedForm;
use Hostplane\TurnstileForWhmcs\Http\FormMatcher;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Http\Responder;
use Hostplane\TurnstileForWhmcs\I18n\Translator;
use Hostplane\TurnstileForWhmcs\Log\EventLog;
use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\RateLimit\FixedWindowLimiter;
use Hostplane\TurnstileForWhmcs\Security\ClientAddress;
use Hostplane\TurnstileForWhmcs\Verification\Outcome;
use Hostplane\TurnstileForWhmcs\Verification\Result;
use Hostplane\TurnstileForWhmcs\Verification\Verifier;

/**
 * Checks the request that submits a protected form. It runs while WHMCS loads the hooks, before
 * WHMCS handles the request, so a refused request creates no account, order, ticket or e-mail.
 *
 * A background form (domain search) is sent in several requests; once it is solved the session
 * remembers it for "background_session_ttl" seconds. Each domain lookup that passes counts towards
 * the visitor's lookup limit.
 */
final class Guard
{
    private const SESSION_KEY = 'TurnstileForWhmcsVerifiedUntil';

    /** Carries the verification to requests WHMCS serves without the session, such as its store API. */
    private const COOKIE = 'turnstile_for_whmcs';

    public function __construct(
        private readonly Settings $settings,
        private readonly Platform $platform,
        private readonly FormRegistry $registry,
        private readonly FormMatcher $matcher,
        private readonly Verifier $verifier,
        private readonly FixedWindowLimiter $limiter,
        private readonly EventLog $log,
        private readonly Translator $translator,
        private readonly Responder $responder,
    ) {
    }

    public function handle(Request $request): void
    {
        if (!$this->settings->isOperational()) {
            return;
        }
        if ($request->sessionVerification() !== '') {
            $this->responder->acknowledge($this->verifySession($request), $this->translator->visitor('failed'));
        }
        if ($this->isExempt()) {
            return;
        }
        $id = $this->matcher->match($request);
        $form = $id !== null && $this->registry->isProtected($id) ? $this->registry->get($id) : null;

        if ($form !== null && !($form->background && $this->isSessionVerified()) && !$this->passes($form, $request)) {
            $this->responder->refuse($request, $this->translator->visitor('failed'));
        }
        if ($this->matcher->isLookup($request, $id) && $this->isOverLookupLimit()) {
            $this->log->recordThrottled($id ?? 'whois', $request);
            $this->responder->throttle($request, $this->translator->visitor('throttled'), $this->settings->int('lookup_window'));
        }
    }

    /**
     * Whether the token is valid for the form. For forms that verify the token in their own code;
     * an unprotected form passes.
     */
    public function verify(string $formId, string $token, Request $request): bool
    {
        $form = $this->registry->isProtected($formId) ? $this->registry->get($formId) : null;

        return $form === null || $this->isExempt() || $this->passes($form, $request, $token);
    }

    /** Whether the visitor has solved a background form and the result is still valid. */
    public function isSessionVerified(): bool
    {
        if ((int) $this->platform->sessionGet(self::SESSION_KEY) > $this->platform->time()) {
            return true;
        }
        [$expires, $signature] = explode('.', $this->platform->cookie(self::COOKIE), 2) + ['', ''];

        return (int) $expires > $this->platform->time() && hash_equals($this->sign((int) $expires), $signature);
    }

    /** Whether the current visitor is not challenged at all. */
    public function isExempt(): bool
    {
        if ($this->settings->bool('exempt_admins') && $this->platform->adminId() > 0) {
            return true;
        }
        if ($this->settings->bool('exempt_clients') && $this->platform->clientId() > 0) {
            return true;
        }
        $allowlist = $this->settings->list('ip_allowlist');

        return $allowlist !== [] && ClientAddress::matches($this->platform->remoteIp(), $allowlist);
    }

    /**
     * Verifies a background form ahead of its first request. Order forms that search from a script
     * instead of a form carry no token field; their requests pass once the session is verified.
     */
    private function verifySession(Request $request): bool
    {
        $id = $request->sessionVerification();
        $form = $this->registry->isProtected($id) ? $this->registry->get($id) : null;
        if ($form === null || !$form->background) {
            return false;
        }

        return $this->isExempt() || $this->isSessionVerified() || $this->passes($form, $request);
    }

    private function passes(ProtectedForm $form, Request $request, ?string $token = null): bool
    {
        $result = $this->verifier->verify($form, $token ?? $request->token());
        $failOpen = in_array($form->id, $this->settings->list('fail_open_forms'), true);
        if ($failOpen && $result->outcome === Outcome::Missing && !$this->verifier->isCloudflareReachable()) {
            $result = new Result(Outcome::Unavailable, 'no token, and Cloudflare cannot be reached');
        }
        $allowed = $result->passed() || ($failOpen && $result->outcome === Outcome::Unavailable);
        $this->log->recordVerification($form->id, $result, $allowed, $request);
        if ($allowed && $form->background) {
            $expires = $this->platform->time() + $this->settings->int('background_session_ttl');
            $this->platform->sessionSet(self::SESSION_KEY, $expires);
            $this->platform->setCookie(self::COOKIE, $expires . '.' . $this->sign($expires), $expires);
        }

        return $allowed;
    }

    /** Signature of the verification cookie: bound to the expiry time and the visitor's network. */
    private function sign(int $expires): string
    {
        $subject = $expires . '|' . ClientAddress::rateKey($this->platform->remoteIp());

        return hash_hmac('sha256', $subject, $this->settings->string('secret_key'));
    }

    private function isOverLookupLimit(): bool
    {
        $limit = $this->settings->int('lookup_limit');
        if ($limit === 0) {
            return false;
        }
        $key = 'domain-lookup:' . ClientAddress::rateKey($this->platform->remoteIp());

        return $this->limiter->hit($key, $this->settings->int('lookup_window')) > $limit;
    }
}
