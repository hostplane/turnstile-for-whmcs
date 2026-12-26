<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Http\HttpResponse;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Module;
use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use Hostplane\TurnstileForWhmcs\Tests\Support\RefusedRequest;
use PHPUnit\Framework\TestCase;

final class GuardTest extends TestCase
{
    public function testLetsAValidSubmissionThrough(): void
    {
        $harness = new Harness();
        $harness->cloudflareAccepts('login');

        $harness->guard->handle(self::login('token'));

        self::assertSame(1, $harness->events->counters[gmdate('Y-m-d', $harness->platform->time)]['login']['passed']);
        self::assertSame([], $harness->events->events);
    }

    public function testRefusesASubmissionWithoutAToken(): void
    {
        $harness = new Harness();

        $refusal = $this->refusal($harness, Harness::post('/register.php', ['register' => 'true'], '/register.php'));

        self::assertSame('refused', $refusal->kind);
        self::assertSame('The security check could not be completed. Please try again.', $refusal->notice);
        self::assertSame([], $harness->http->requests);
        self::assertSame('missing', $harness->events->events[0]['outcome']);
        self::assertFalse($harness->events->events[0]['allowed']);
    }

    public function testRefusesARejectedToken(): void
    {
        $harness = new Harness();
        $harness->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);

        self::assertSame('refused', $this->refusal($harness, self::login('token'))->kind);
    }

    public function testIgnoresRequestsThatSubmitNoProtectedForm(): void
    {
        $harness = new Harness();

        $harness->guard->handle(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/clientarea.php', 'SCRIPT_NAME' => '/clientarea.php']));

        self::assertSame([], $harness->events->counters);
    }

    public function testIgnoresAFormThatIsSwitchedOff(): void
    {
        $harness = new Harness(['forms' => ['register']]);

        $harness->guard->handle(self::login(''));

        self::assertSame([], $harness->events->counters);
    }

    public function testDoesNothingWithoutKeysOrWhenDisabled(): void
    {
        $withoutKeys = new Harness(['secret_key' => '']);
        $disabled = new Harness(['enabled' => false]);

        $withoutKeys->guard->handle(self::login(''));
        $disabled->guard->handle(self::login(''));

        self::assertSame([], $withoutKeys->events->counters);
        self::assertSame([], $disabled->events->counters);
    }

    public function testLetsTheLoginThroughWhileCloudflareIsUnreachable(): void
    {
        $harness = new Harness();
        $harness->http->queue(new HttpResponse(0, '', 'Connection timed out'));

        $harness->guard->handle(self::login('token'));

        self::assertSame('unavailable', $harness->events->events[0]['outcome']);
        self::assertTrue($harness->events->events[0]['allowed']);
    }

    public function testLetsTheLoginThroughWhenTheWidgetCannotLoadEither(): void
    {
        $harness = new Harness();
        $harness->http->queue(new HttpResponse(0, '', 'Connection timed out'));

        $harness->guard->handle(self::login(''));

        self::assertSame('unavailable', $harness->events->events[0]['outcome']);
        self::assertTrue($harness->events->events[0]['allowed']);
    }

    public function testRefusesALoginWithoutATokenWhileCloudflareAnswers(): void
    {
        $harness = new Harness();
        $harness->cloudflareIsReachable();

        $kinds = array_map(fn (string $token): string => $this->refusal($harness, self::login($token))->kind, ['', '']);

        self::assertSame(['refused', 'refused'], $kinds);
        self::assertCount(1, $harness->http->requests, 'The answer is shared by the requests that follow.');
        self::assertSame('missing', $harness->events->events[0]['outcome']);
    }

    public function testKeepsOtherFormsClosedWhileCloudflareIsUnreachable(): void
    {
        $harness = new Harness();
        $harness->http->queue(new HttpResponse(0, '', 'Connection timed out'));
        $request = Harness::post('/register.php', ['register' => 'true', Module::TOKEN_FIELD => 'token'], '/register.php');

        self::assertSame('refused', $this->refusal($harness, $request)->kind);
    }

    public function testDoesNotChallengeSignedInAdministrators(): void
    {
        $harness = new Harness();
        $harness->platform->adminId = 1;

        $harness->guard->handle(self::login(''));

        self::assertSame([], $harness->events->counters);
    }

    public function testChallengesAdministratorsWhenTheExemptionIsOff(): void
    {
        $harness = new Harness(['exempt_admins' => false]);
        $harness->platform->adminId = 1;
        $harness->cloudflareIsReachable();

        self::assertSame('refused', $this->refusal($harness, self::login(''))->kind);
    }

    public function testChallengesSignedInClientsUnlessExempt(): void
    {
        $ticket = Harness::post('/submitticket.php?step=3', [], '/submitticket.php');
        $challenged = new Harness();
        $challenged->platform->clientId = 7;
        $exempt = new Harness(['exempt_clients' => true]);
        $exempt->platform->clientId = 7;

        self::assertSame('refused', $this->refusal($challenged, $ticket)->kind);
        $exempt->guard->handle($ticket);
        self::assertSame([], $exempt->events->counters);
    }

    public function testDoesNotChallengeAllowlistedAddresses(): void
    {
        $harness = new Harness(['ip_allowlist' => ['203.0.113.0/24']]);

        $harness->guard->handle(self::login(''));

        self::assertSame([], $harness->events->counters);
    }

    public function testRemembersASolvedDomainFormInTheSession(): void
    {
        $harness = new Harness();
        $harness->cloudflareAccepts('domain');
        $search = Harness::post('/domain/check', ['domain' => 'example.com', Module::TOKEN_FIELD => 'token']);
        $followUp = Harness::post('/domain/check', ['domain' => 'example.org']);

        $harness->guard->handle($search);
        $harness->guard->handle($followUp);

        self::assertTrue($harness->guard->isSessionVerified());
        self::assertCount(1, $harness->http->requests);
    }

    public function testAsksAgainOnceTheSessionValidityHasPassed(): void
    {
        $harness = new Harness(['background_session_ttl' => 60]);
        $harness->cloudflareAccepts('domain');
        $harness->guard->handle(Harness::post('/domain/check', [Module::TOKEN_FIELD => 'token']));
        $harness->platform->time += 61;

        self::assertFalse($harness->guard->isSessionVerified());
        self::assertSame('refused', $this->refusal($harness, Harness::post('/domain/check'))->kind);
    }

    public function testThrottlesDomainLookupsOverTheLimit(): void
    {
        $harness = new Harness(['lookup_limit' => 2, 'lookup_window' => 300]);
        $harness->cloudflareAccepts('domain');
        $harness->guard->handle(Harness::post('/domain/check', [Module::TOKEN_FIELD => 'token']));
        $harness->guard->handle(Harness::post('/domain/check'));

        $refusal = $this->refusal($harness, Harness::post('/domain/check'));

        self::assertSame('throttled', $refusal->kind);
        self::assertSame('throttled', $harness->events->events[0]['outcome']);
    }

    public function testCountsLookupsPerVisitor(): void
    {
        $harness = new Harness(['lookup_limit' => 1, 'forms' => []]);
        $harness->guard->handle(Harness::post('/domain/check'));
        $harness->platform->remoteIp = '198.51.100.20';

        $harness->guard->handle(Harness::post('/domain/check'));

        self::assertSame([], $harness->events->events);
    }

    public function testLimitsWhoisLookupsThatHaveNoForm(): void
    {
        $harness = new Harness(['lookup_limit' => 1]);
        $whois = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/whois.php?domain=example.com', 'SCRIPT_NAME' => '/whois.php']);
        $harness->guard->handle($whois);

        self::assertSame('throttled', $this->refusal($harness, $whois)->kind);
    }

    public function testDoesNotLimitLookupsWhenTheLimitIsZero(): void
    {
        $harness = new Harness(['lookup_limit' => 0, 'forms' => []]);

        for ($i = 0; $i < 5; $i++) {
            $harness->guard->handle(Harness::post('/domain/check'));
        }

        self::assertSame([], $harness->events->events);
    }

    public function testVerifiesFormsThatCheckTheTokenInTheirOwnCode(): void
    {
        $harness = new Harness(['custom_forms' => [['id' => 'quote', 'selector' => 'form#quote', 'path' => '']]]);
        $harness->cloudflareAccepts('quote');
        $request = Harness::post('/quote.php', [], '/quote.php');

        self::assertTrue($harness->guard->verify('quote', 'token', $request));
        self::assertFalse($harness->guard->verify('quote', '', $request));
        self::assertTrue($harness->guard->verify('unknown-form', '', $request));
    }

    public function testChecksCustomFormsByTheirRequestPattern(): void
    {
        $harness = new Harness(['custom_forms' => [['id' => 'quote', 'selector' => 'form#quote', 'path' => '/index.php?m=quotes*']]]);

        self::assertSame('refused', $this->refusal($harness, Harness::post('/index.php?m=quotes&a=send'))->kind);
    }

    private static function login(string $token): Request
    {
        return Harness::post('/login', ['username' => 'user@example.com', 'password' => 'secret', Module::TOKEN_FIELD => $token]);
    }

    public function testVerifiesADomainFormForTheSessionAheadOfItsRequests(): void
    {
        $harness = new Harness();
        $harness->cloudflareAccepts('domain');
        $call = Harness::post('/cart.php', [Request::SESSION_VERIFICATION_FIELD => 'domain_check', Module::TOKEN_FIELD => 'token']);

        self::assertSame('acknowledged', $this->refusal($harness, $call)->kind);
        self::assertTrue($harness->guard->isSessionVerified());

        $harness->guard->handle(Harness::post('/domain/check', ['domain' => 'example.com']));
    }

    public function testVerificationReachesRequestsWithoutTheSession(): void
    {
        $harness = new Harness();
        $harness->cloudflareAccepts('domain');
        $harness->guard->handle(Harness::post('/domain/check', [Module::TOKEN_FIELD => 'token']));
        $harness->platform->session = [];

        self::assertTrue($harness->guard->isSessionVerified());

        $harness->platform->remoteIp = '198.51.100.99';
        self::assertFalse($harness->guard->isSessionVerified(), 'The cookie is bound to the network it was issued to.');

        $harness->platform->remoteIp = '203.0.113.10';
        $harness->platform->time += 86400 * 30;
        self::assertFalse($harness->guard->isSessionVerified(), 'The cookie expires.');
    }

    public function testForgedVerificationCookieIsIgnored(): void
    {
        $harness = new Harness();
        $harness->platform->cookies['turnstile_for_whmcs'] = ($harness->platform->time + 600) . '.' . str_repeat('0', 64);

        self::assertFalse($harness->guard->isSessionVerified());
    }

    public function testSessionVerificationNeedsAValidToken(): void
    {
        $harness = new Harness();
        $harness->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);
        $call = Harness::post('/cart.php', [Request::SESSION_VERIFICATION_FIELD => 'domain_check', Module::TOKEN_FIELD => 'forged']);

        self::assertSame('refused', $this->refusal($harness, $call)->kind);
        self::assertFalse($harness->guard->isSessionVerified());
    }

    public function testSessionVerificationIsLimitedToBackgroundForms(): void
    {
        $harness = new Harness();
        $call = Harness::post('/cart.php', [Request::SESSION_VERIFICATION_FIELD => 'login', Module::TOKEN_FIELD => 'token']);

        self::assertSame('refused', $this->refusal($harness, $call)->kind);
        self::assertSame([], $harness->http->requests);
    }

    private function refusal(Harness $harness, Request $request): RefusedRequest
    {
        try {
            $harness->guard->handle($request);
        } catch (RefusedRequest $refusal) {
            return $refusal;
        }
        self::fail('The request was not refused.');
    }
}
