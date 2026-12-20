<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Form\ProtectedForm;
use Hostplane\TurnstileForWhmcs\Http\HttpResponse;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakeHttpClient;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemoryKeyValueStore;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemorySettingsStore;
use Hostplane\TurnstileForWhmcs\Verification\Outcome;
use Hostplane\TurnstileForWhmcs\Verification\Verifier;
use PHPUnit\Framework\TestCase;

final class VerifierTest extends TestCase
{
    private FakeHttpClient $http;
    private Settings $settings;
    private Verifier $verifier;
    private ProtectedForm $login;
    private ProtectedForm $domainCheck;

    protected function setUp(): void
    {
        $platform = new FakePlatform();
        $this->http = new FakeHttpClient();
        $this->settings = new Settings(new MemorySettingsStore(), $platform);
        $this->settings->update(['site_key' => 'site', 'secret_key' => 'secret']);
        $this->verifier = new Verifier($this->settings, $platform, $this->http, new MemoryKeyValueStore());
        $forms = FormRegistry::builtIn();
        $this->login = $forms[FormRegistry::LOGIN];
        $this->domainCheck = $forms[FormRegistry::DOMAIN_CHECK];
    }

    public function testPassesATokenCloudflareConfirmsForThisSiteAndForm(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com', 'action' => 'login']);

        $result = $this->verifier->verify($this->login, 'token');

        self::assertSame(Outcome::Passed, $result->outcome);
        self::assertSame(['secret' => 'secret', 'response' => 'token', 'remoteip' => '203.0.113.10'], $this->http->lastForm());
    }

    public function testDoesNotAskCloudflareWithoutAToken(): void
    {
        $result = $this->verifier->verify($this->login, '');

        self::assertSame(Outcome::Missing, $result->outcome);
        self::assertSame([], $this->http->requests);
    }

    public function testOmitsTheVisitorAddressWhenSwitchedOff(): void
    {
        $this->settings->update(['send_remote_ip' => false]);
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com']);

        $this->verifier->verify($this->login, 'token');

        self::assertArrayNotHasKey('remoteip', $this->http->lastForm());
    }

    public function testFailsARejectedTokenAndReportsTheErrorCodes(): void
    {
        $this->http->queueJson(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);

        $result = $this->verifier->verify($this->login, 'token');

        self::assertSame(Outcome::Failed, $result->outcome);
        self::assertStringContainsString('timeout-or-duplicate', $result->reason);
    }

    public function testFailsATokenIssuedForAnotherHostName(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'evil.example.net', 'action' => 'login']);

        $result = $this->verifier->verify($this->login, 'token');

        self::assertSame(Outcome::Failed, $result->outcome);
        self::assertStringContainsString('evil.example.net', $result->reason);
    }

    public function testAcceptsAdditionalHostNamesFromTheSettings(): void
    {
        $this->settings->update(['hostnames' => 'shop.example.org']);
        $this->http->queueJson(['success' => true, 'hostname' => 'shop.example.org', 'action' => 'login']);

        self::assertTrue($this->verifier->verify($this->login, 'token')->passed());
        self::assertSame(['billing.example.com', 'shop.example.org'], $this->verifier->allowedHostnames());
    }

    public function testSkipsTheHostNameCheckWhenSwitchedOff(): void
    {
        $this->settings->update(['verify_hostname' => false]);
        $this->http->queueJson(['success' => true, 'hostname' => 'example.com']);

        self::assertTrue($this->verifier->verify($this->login, 'token')->passed());
    }

    public function testFailsATokenSolvedOnAnotherForm(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com', 'action' => 'contact']);

        $result = $this->verifier->verify($this->login, 'token');

        self::assertSame(Outcome::Failed, $result->outcome);
        self::assertStringContainsString('another form', $result->reason);
    }

    public function testPassesATokenWithoutAnActionAsTestKeysReturnIt(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com']);

        self::assertTrue($this->verifier->verify($this->login, 'token')->passed());
    }

    public function testReportsCloudflareAsUnavailableOnTransportErrors(): void
    {
        $this->http->queue(new HttpResponse(0, '', 'Connection timed out'));

        $result = $this->verifier->verify($this->login, 'token');

        self::assertSame(Outcome::Unavailable, $result->outcome);
        self::assertStringContainsString('Connection timed out', $result->reason);
    }

    public function testReportsCloudflareAsUnavailableOnServerAndInternalErrors(): void
    {
        $this->http->queue(new HttpResponse(503, 'Service Unavailable'));
        $this->http->queueJson(['success' => false, 'error-codes' => ['internal-error']]);
        $this->http->queue(new HttpResponse(200, '<html>not json</html>'));

        self::assertSame(Outcome::Unavailable, $this->verifier->verify($this->login, 'one')->outcome);
        self::assertSame(Outcome::Unavailable, $this->verifier->verify($this->login, 'two')->outcome);
        self::assertSame(Outcome::Unavailable, $this->verifier->verify($this->login, 'three')->outcome);
    }

    public function testKeepsResponseValuesOutOfTheLogUnlessTheyAreHarmless(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => "evil.example.net\n<script>", 'action' => 'login']);

        $result = $this->verifier->verify($this->login, 'token');

        self::assertStringNotContainsString('<', $result->reason);
        self::assertStringNotContainsString("\n", $result->reason);
    }

    public function testVerifiesATokenSharedByConcurrentRequestsOnce(): void
    {
        $this->http->queueJson(['success' => true, 'hostname' => 'billing.example.com', 'action' => 'domain']);

        $first = $this->verifier->verify($this->domainCheck, 'shared-token');
        $second = $this->verifier->verify($this->domainCheck, 'shared-token');

        self::assertTrue($first->passed());
        self::assertTrue($second->passed());
        self::assertCount(1, $this->http->requests);
    }

    public function testSharesARejectedResultAsWell(): void
    {
        $this->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);

        $this->verifier->verify($this->domainCheck, 'shared-token');
        $second = $this->verifier->verify($this->domainCheck, 'shared-token');

        self::assertSame(Outcome::Failed, $second->outcome);
        self::assertStringContainsString('invalid-input-response', $second->reason);
        self::assertCount(1, $this->http->requests);
    }

    public function testProbesTheSecretKey(): void
    {
        $this->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);
        $this->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-secret']]);
        $this->http->queue(new HttpResponse(0, '', 'Could not resolve host'));

        self::assertSame(Outcome::Passed, $this->verifier->probeSecret('good')->outcome);
        self::assertSame(Outcome::Failed, $this->verifier->probeSecret('bad')->outcome);
        self::assertSame(Outcome::Unavailable, $this->verifier->probeSecret('good')->outcome);
    }
}
