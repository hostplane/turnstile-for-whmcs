<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Cloudflare\Api;
use Hostplane\TurnstileForWhmcs\Cloudflare\ApiException;
use Hostplane\TurnstileForWhmcs\Cloudflare\Widget;
use Hostplane\TurnstileForWhmcs\Http\HttpResponse;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class CloudflareApiTest extends TestCase
{
    private const ACCOUNT = '0123456789abcdef0123456789abcdef';
    private const BASE = 'https://api.cloudflare.com/client/v4/accounts/' . self::ACCOUNT . '/challenges/widgets';

    private FakeHttpClient $http;
    private Api $api;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->api = new Api($this->http, self::ACCOUNT, 'api-token');
    }

    public function testListsTheWidgetsOfEveryPage(): void
    {
        $this->http->queueJson([
            'success' => true,
            'result' => [['sitekey' => 'key-1', 'name' => 'One', 'domains' => ['example.com'], 'mode' => 'managed']],
            'result_info' => ['total_pages' => 2],
        ]);
        $this->http->queueJson([
            'success' => true,
            'result' => [['sitekey' => 'key-2', 'name' => 'Two', 'domains' => [], 'mode' => 'invisible']],
            'result_info' => ['total_pages' => 2],
        ]);

        $widgets = $this->api->listWidgets();

        self::assertSame(['key-1', 'key-2'], array_map(static fn (Widget $widget): string => $widget->siteKey, $widgets));
        self::assertSame(self::BASE . '?page=2&per_page=50', $this->http->requests[1]['url']);
        self::assertSame('Bearer api-token', $this->http->requests[0]['headers']['Authorization']);
    }

    public function testCreatesAWidgetAndReturnsItsKeys(): void
    {
        $this->http->queueJson(['success' => true, 'result' => [
            'sitekey' => 'key',
            'secret' => 'secret',
            'name' => 'Billing',
            'domains' => ['billing.example.com'],
            'mode' => 'managed',
        ]]);

        $widget = $this->api->createWidget('Billing', ['billing.example.com'], 'managed');

        self::assertSame('secret', $widget->secret);
        self::assertSame('POST', $this->http->requests[0]['method']);
        self::assertSame(self::BASE, $this->http->requests[0]['url']);
        self::assertSame(
            ['name' => 'Billing', 'domains' => ['billing.example.com'], 'mode' => 'managed'],
            json_decode((string) $this->http->requests[0]['body'], true),
        );
    }

    public function testUpdatesAndRotates(): void
    {
        $this->http->queueJson(['success' => true, 'result' => ['sitekey' => 'key']]);
        $this->http->queueJson(['success' => true, 'result' => ['sitekey' => 'key', 'secret' => 'new-secret']]);

        $this->api->updateWidget('key', 'Billing', ['billing.example.com'], 'invisible');
        $rotated = $this->api->rotateSecret('key');

        self::assertSame('PUT', $this->http->requests[0]['method']);
        self::assertSame(self::BASE . '/key', $this->http->requests[0]['url']);
        self::assertSame(self::BASE . '/key/rotate_secret', $this->http->requests[1]['url']);
        self::assertSame(['invalidate_immediately' => false], json_decode((string) $this->http->requests[1]['body'], true));
        self::assertSame('new-secret', $rotated->secret);
    }

    public function testReportsTheErrorsCloudflareReturns(): void
    {
        $this->http->queueJson(['success' => false, 'errors' => [['code' => 10000, 'message' => 'Authentication error']]], 403);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Authentication error (10000)');

        $this->api->listWidgets();
    }

    public function testReportsTransportErrors(): void
    {
        $this->http->queue(new HttpResponse(0, '', 'Could not resolve host'));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Could not resolve host');

        $this->api->getWidget('key');
    }

    public function testValidatesAccountIds(): void
    {
        self::assertTrue(Api::isValidAccountId(self::ACCOUNT));
        self::assertFalse(Api::isValidAccountId('account'));
        self::assertFalse(Api::isValidAccountId(self::ACCOUNT . '/../zones'));
    }

    public function testAWidgetCoversItsDomainsAndTheirSubdomains(): void
    {
        $widget = new Widget('key', '', 'Billing', ['example.com'], 'managed');

        self::assertTrue($widget->covers('example.com'));
        self::assertTrue($widget->covers('Billing.Example.com'));
        self::assertFalse($widget->covers('notexample.com'));
        self::assertFalse($widget->covers('example.org'));
    }
}
