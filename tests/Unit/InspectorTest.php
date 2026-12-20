<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Cloudflare\Api;
use Hostplane\TurnstileForWhmcs\Diagnostics\Check;
use Hostplane\TurnstileForWhmcs\Diagnostics\Inspector;
use Hostplane\TurnstileForWhmcs\Diagnostics\Status;
use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use PHPUnit\Framework\TestCase;

final class InspectorTest extends TestCase
{
    private const ACCOUNT_ID = '0123456789abcdef0123456789abcdef';

    public function testHealthySetupReportsNoProblem(): void
    {
        $harness = new Harness(['fail_open_forms' => ['login']]);

        foreach (self::inspect($harness) as $check) {
            self::assertContains($check->status, [Status::Ok, Status::Info], $check->id . '.' . $check->message);
        }
    }

    public function testMissingKeysComeFirst(): void
    {
        $checks = self::inspect(new Harness(['site_key' => '', 'secret_key' => '']));

        self::assertSame('keys', $checks[0]->id);
        self::assertSame(Status::Error, $checks[0]->status);
    }

    public function testTestKeysAreReported(): void
    {
        $check = self::find(self::inspect(new Harness(['site_key' => '1x00000000000000000000AA'])), 'test_keys');

        self::assertSame(Status::Warning, $check?->status);
    }

    public function testBuiltInCaptchaIsReported(): void
    {
        $harness = new Harness();
        $harness->platform->config['CaptchaSetting'] = 'on';

        self::assertSame('enabled', self::find(self::inspect($harness), 'builtin_captcha')?->message);
    }

    public function testInternalVisitorAddressIsReported(): void
    {
        $harness = new Harness();
        $harness->platform->remoteIp = '10.0.0.5';

        $check = self::find(self::inspect($harness, '10.0.0.5'), 'visitor_address');

        self::assertSame(Status::Warning, $check?->status);
        self::assertSame('internal', $check->message);
    }

    public function testAddressTakenFromAProxyHeaderIsRecognised(): void
    {
        $check = self::find(self::inspect(new Harness(), '198.51.100.7'), 'visitor_address');

        self::assertSame('proxied', $check?->message);
    }

    public function testFailingOpenOnFormsThatCreateRecordsIsReported(): void
    {
        $check = self::find(self::inspect(new Harness(['fail_open_forms' => ['login', 'register']])), 'fail_open');

        self::assertSame(Status::Warning, $check?->status);
        self::assertSame(['register'], $check->arguments);
    }

    public function testFormThatNeverReceivesATokenIsReported(): void
    {
        $harness = new Harness(['forms' => ['login', 'contact']]);
        $day = gmdate('Y-m-d', $harness->platform->time);
        for ($i = 0; $i < 10; $i++) {
            $harness->events->count($day, 'contact', 'missing');
            $harness->events->count($day, 'login', 'missing');
        }
        $harness->events->count($day, 'login', 'passed');

        $coverage = array_values(array_filter(self::inspect($harness), static fn (Check $check): bool => $check->id === 'coverage'));

        self::assertCount(1, $coverage);
        self::assertSame('contact', $coverage[0]->arguments[0]);
    }

    public function testRejectedSecretIsReported(): void
    {
        $harness = new Harness();
        $harness->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-secret']]);

        $check = self::find(self::inspect($harness, online: true), 'secret');

        self::assertSame(Status::Error, $check?->status);
        self::assertSame('rejected', $check->message);
    }

    public function testWidgetThatDoesNotCoverTheSystemHostIsReported(): void
    {
        $harness = new Harness();
        $harness->http->queueJson(['success' => false, 'error-codes' => ['invalid-input-response']]);
        $harness->http->queueJson(['success' => true, 'result' => [
            ['sitekey' => 'site', 'name' => 'Billing', 'domains' => ['other.example.net'], 'mode' => 'managed'],
        ]]);

        $check = self::find(self::inspect($harness, online: true, connected: true), 'cloudflare');

        self::assertSame(Status::Error, $check?->status);
        self::assertSame('hostname_missing', $check->message);
    }

    /** @return list<Check> */
    private static function inspect(Harness $harness, string $connection = '203.0.113.10', bool $online = false, bool $connected = false): array
    {
        $inspector = new Inspector(
            $harness->settings,
            $harness->platform,
            $harness->registry,
            $harness->verifier,
            $harness->events,
            $connected ? new Api($harness->http, self::ACCOUNT_ID, 'token') : null,
        );

        return $inspector->inspect($connection, $online);
    }

    /** @param list<Check> $checks */
    private static function find(array $checks, string $id): ?Check
    {
        foreach ($checks as $check) {
            if ($check->id === $id) {
                return $check;
            }
        }

        return null;
    }
}
