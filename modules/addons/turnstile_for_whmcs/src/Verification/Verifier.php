<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Verification;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\ProtectedForm;
use Hostplane\TurnstileForWhmcs\Http\HttpClient;
use Hostplane\TurnstileForWhmcs\Http\HttpResponse;
use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\Storage\KeyValueStore;

/**
 * Server-side verification of widget tokens with Cloudflare (siteverify).
 *
 * A token passes when Cloudflare confirms it and, depending on the settings, it was issued for one
 * of the allowed host names and for the form it is submitted with.
 */
final class Verifier
{
    public const ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Seconds the result of a token shared by concurrent requests is kept; tokens expire after 300. */
    private const SHARED_RESULT_TTL = 300;
    private const SHARED_LOCK_TIMEOUT = 10;

    /** Seconds for which requests without a token share the answer whether Cloudflare can be reached. */
    private const REACHABLE_TTL = 60;

    public function __construct(
        private readonly Settings $settings,
        private readonly Platform $platform,
        private readonly HttpClient $http,
        private readonly KeyValueStore $store,
    ) {
    }

    public function verify(ProtectedForm $form, string $token): Result
    {
        if ($token === '') {
            return new Result(Outcome::Missing, 'no token');
        }

        return $form->background ? $this->verifyShared($form, $token) : $this->ask($form, $token);
    }

    /**
     * Whether Cloudflare answers the server. While it does not, the widget cannot load either, so
     * visitors have no token to send.
     */
    public function isCloudflareReachable(): bool
    {
        $key = 'reachable';

        return $this->store->synchronized($key, self::SHARED_LOCK_TIMEOUT, function () use ($key): bool {
            $cached = $this->store->get($key);
            if ($cached !== null) {
                return $cached === 'yes';
            }
            $response = $this->post(['secret' => $this->settings->string('secret_key'), 'response' => 'probe'])->json();
            $reachable = $response !== null && !in_array('internal-error', self::errorCodes($response), true);
            $this->store->set($key, $reachable ? 'yes' : 'no', self::REACHABLE_TTL);

            return $reachable;
        });
    }

    /**
     * Host names a token may be issued for: the host of the System URL and the additional host
     * names of the settings.
     *
     * @return list<string>
     */
    public function allowedHostnames(): array
    {
        $system = strtolower((string) parse_url($this->platform->systemUrl(), PHP_URL_HOST));

        return array_values(array_unique(array_filter([$system, ...$this->settings->list('hostnames')])));
    }

    /**
     * Checks a secret key without a visitor: Cloudflare rejects the placeholder token, and the error
     * codes tell whether it accepted the secret.
     */
    public function probeSecret(string $secret): Result
    {
        $response = $this->post(['secret' => $secret, 'response' => 'probe'])->json();
        if ($response === null) {
            return new Result(Outcome::Unavailable, 'no valid answer from Cloudflare');
        }
        $codes = self::errorCodes($response);
        if (array_intersect($codes, ['invalid-input-secret', 'missing-input-secret']) !== []) {
            return new Result(Outcome::Failed, 'Cloudflare does not accept the secret key');
        }

        return new Result(Outcome::Passed, 'Cloudflare accepts the secret key');
    }

    /**
     * Verifies a token that several concurrent requests carry, as a domain search does. Cloudflare
     * accepts a token once, so the first request verifies it under a lock and keeps the result
     * briefly; the other requests with the same token use that result.
     */
    private function verifyShared(ProtectedForm $form, string $token): Result
    {
        $key = 'token:' . hash('sha256', $token);

        return $this->store->synchronized($key, self::SHARED_LOCK_TIMEOUT, function () use ($form, $token, $key): Result {
            $cached = json_decode((string) $this->store->get($key), true);
            $outcome = is_array($cached) ? Outcome::tryFrom((string) ($cached['outcome'] ?? '')) : null;
            if ($outcome !== null) {
                return new Result($outcome, (string) ($cached['reason'] ?? ''));
            }
            $result = $this->ask($form, $token);
            $this->store->set(
                $key,
                (string) json_encode(['outcome' => $result->outcome->value, 'reason' => $result->reason]),
                self::SHARED_RESULT_TTL,
            );

            return $result;
        });
    }

    private function ask(ProtectedForm $form, string $token): Result
    {
        $fields = ['secret' => $this->settings->string('secret_key'), 'response' => $token];
        if ($this->settings->bool('send_remote_ip')) {
            $fields['remoteip'] = $this->platform->remoteIp();
        }
        $answer = $this->post($fields);
        $response = $answer->status === 200 ? $answer->json() : null;
        $codes = $response === null ? [] : self::errorCodes($response);

        if ($response === null || in_array('internal-error', $codes, true)) {
            $detail = 'HTTP ' . $answer->status . ($answer->error !== '' ? ', ' . $answer->error : '') . ($codes !== [] ? ', ' . implode(' ', $codes) : '');

            return new Result(Outcome::Unavailable, 'no valid answer from Cloudflare (' . $detail . ')');
        }
        if (($response['success'] ?? false) !== true) {
            return new Result(Outcome::Failed, 'token rejected (' . (implode(' ', $codes) ?: 'no reason given') . ')');
        }
        $hostname = strtolower((string) ($response['hostname'] ?? ''));
        if ($this->settings->bool('verify_hostname') && !in_array($hostname, $this->allowedHostnames(), true)) {
            return new Result(Outcome::Failed, 'token issued for another host name (' . self::clean($hostname, '.') . ')');
        }
        // Cloudflare's test keys return no action; a real token carries the action of its widget.
        $action = (string) ($response['action'] ?? '');
        if ($this->settings->bool('verify_action') && $action !== '' && $action !== $form->action) {
            return new Result(Outcome::Failed, 'token issued for another form (' . self::clean($action, '_') . ')');
        }

        return new Result(Outcome::Passed);
    }

    /** @param array<string, string> $fields */
    private function post(array $fields): HttpResponse
    {
        return $this->http->request(
            'POST',
            self::ENDPOINT,
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            http_build_query($fields, '', '&'),
            $this->settings->int('verify_timeout'),
        );
    }

    /**
     * @param array<string, mixed> $response
     * @return list<string>
     */
    private static function errorCodes(array $response): array
    {
        return array_values(array_map(
            static fn ($code): string => self::clean(strtolower((string) $code), ''),
            (array) ($response['error-codes'] ?? []),
        ));
    }

    /** Reduces a value taken from a response to characters that are safe to log. */
    private static function clean(string $value, string $extra): string
    {
        return substr((string) preg_replace('/[^A-Za-z0-9' . preg_quote($extra, '/') . '-]/', '', $value), 0, 80);
    }
}
