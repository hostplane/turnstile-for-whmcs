<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Integration;

use Hostplane\TurnstileForWhmcs\Admin\Controller;
use Hostplane\TurnstileForWhmcs\Container;
use Hostplane\TurnstileForWhmcs\Log\DatabaseEventStore;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakeHttpClient;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemoryKeyValueStore;

/**
 * Drives the admin page the way WHMCS does: an action answers with a redirect, and the page that
 * follows shows its messages.
 */
final class AdminControllerTest extends DatabaseTestCase
{
    private const ACCOUNT_ID = '0123456789abcdef0123456789abcdef';

    private FakePlatform $platform;
    private FakeHttpClient $http;
    private Container $container;

    /** @var list<string> */
    private array $redirects = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->platform = new FakePlatform();
        $this->http = new FakeHttpClient();
        $this->container = new Container([
            'platform' => $this->platform,
            'http' => $this->http,
            'store' => new MemoryKeyValueStore(),
        ]);
    }

    /** @return iterable<string, array{string}> */
    public static function tabs(): iterable
    {
        foreach (['overview', 'settings', 'forms', 'cloudflare', 'diagnostics', 'log'] as $tab) {
            yield $tab => [$tab];
        }
    }

    /** @dataProvider tabs */
    public function testEveryTabRendersBeforeAndAfterSetup(string $tab): void
    {
        self::assertStringContainsString('tab=' . $tab, $this->get($tab));

        $this->container->settings()->update(['site_key' => 'site', 'secret_key' => 'secret']);
        (new DatabaseEventStore())->count(gmdate('Y-m-d', $this->platform->time()), 'login', 'passed');
        (new DatabaseEventStore())->add([
            'created_at' => '2026-03-01 10:00:00',
            'form' => 'login',
            'outcome' => 'failed',
            'reason' => '<script>alert(1)</script>',
            'allowed' => false,
            'ip' => '203.0.113.10',
            'path' => '/login',
        ]);

        $html = $this->get($tab);

        self::assertStringContainsString('tab=' . $tab, $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testUnknownTabFallsBackToTheOverview(): void
    {
        self::assertSame($this->get('overview'), $this->get('nonsense'));
    }

    public function testSettingsAreSaved(): void
    {
        $this->post('settings', [
            'action' => 'save_settings',
            'enabled' => '1',
            'site_key' => 'site',
            'secret_key' => 'secret',
            'hostnames' => "https://Shop.example.com/cart\nbilling.example.com",
            'ip_allowlist' => '198.51.100.0/24, not-an-address',
            'verify_timeout' => '8',
        ]);
        $settings = $this->container->settings();

        self::assertSame('site', $settings->string('site_key'));
        self::assertSame('secret', $settings->string('secret_key'));
        self::assertSame(['shop.example.com', 'billing.example.com'], $settings->list('hostnames'));
        self::assertSame(['198.51.100.0/24'], $settings->list('ip_allowlist'));
        self::assertSame(8, $settings->int('verify_timeout'));
    }

    public function testEmptySecretFieldKeepsTheStoredSecret(): void
    {
        $this->container->settings()->update(['site_key' => 'site', 'secret_key' => 'secret']);

        $this->post('settings', ['action' => 'save_settings', 'site_key' => 'other', 'secret_key' => '']);

        self::assertSame('other', $this->container->settings()->string('site_key'));
        self::assertSame('secret', $this->container->settings()->string('secret_key'));
    }

    public function testSecretIsNeverPrinted(): void
    {
        $this->container->settings()->update(['site_key' => 'site', 'secret_key' => 'very-secret-value']);

        foreach (['overview', 'settings', 'cloudflare', 'diagnostics'] as $tab) {
            self::assertStringNotContainsString('very-secret-value', $this->get($tab), $tab);
        }
    }

    public function testCustomFormIsAddedAndDeleted(): void
    {
        $this->post('forms', ['action' => 'add_custom_form', 'id' => 'Callback', 'selector' => 'form#callback', 'path' => '/callback.php']);

        self::assertSame(
            [['id' => 'callback', 'selector' => 'form#callback', 'path' => '/callback.php']],
            $this->container->settings()->json('custom_forms'),
        );

        $this->post('forms', ['action' => 'delete_custom_form', 'id' => 'callback']);

        self::assertSame([], $this->container->settings()->json('custom_forms'));
    }

    public function testCustomFormCannotTakeTheNameOfABuiltInForm(): void
    {
        $this->post('forms', ['action' => 'add_custom_form', 'id' => 'login', 'selector' => 'form#other', 'path' => '/other.php']);

        self::assertSame([], $this->container->settings()->json('custom_forms'));
    }

    public function testCloudflareCredentialsAreStoredOnlyWhenAccepted(): void
    {
        $this->http->queueJson(['success' => false, 'errors' => [['code' => 10000, 'message' => 'Authentication error']]], 403);
        $html = $this->post('cloudflare', ['action' => 'cloudflare_connect', 'cf_account_id' => self::ACCOUNT_ID, 'cf_api_token' => 'token']);

        self::assertStringContainsString('Authentication error', $html);
        self::assertNull($this->container->cloudflare());

        $this->http->queueJson(['success' => true, 'result' => []]);
        $this->http->queueJson(['success' => true, 'result' => []]);
        $this->post('cloudflare', ['action' => 'cloudflare_connect', 'cf_account_id' => self::ACCOUNT_ID, 'cf_api_token' => 'token']);

        self::assertNotNull($this->container->cloudflare());
        self::assertSame(self::ACCOUNT_ID, $this->container->settings()->string('cf_account_id'));
    }

    public function testCreatedWidgetBecomesTheModulesWidget(): void
    {
        $this->container->settings()->update(['cf_account_id' => self::ACCOUNT_ID, 'cf_api_token' => 'token']);
        $widget = ['sitekey' => 'new-site', 'secret' => 'new-secret', 'name' => 'Billing', 'domains' => ['billing.example.com'], 'mode' => 'managed'];
        $this->http->queueJson(['success' => true, 'result' => $widget]);
        $this->http->queueJson(['success' => true, 'result' => [$widget]]);

        $this->post('cloudflare', ['action' => 'cloudflare_create_widget', 'name' => 'Billing', 'mode' => 'managed']);

        self::assertSame('new-site', $this->container->settings()->string('site_key'));
        self::assertSame('new-secret', $this->container->settings()->string('secret_key'));
        self::assertSame('POST', $this->http->requests[0]['method']);
        self::assertStringContainsString('billing.example.com', (string) $this->http->requests[0]['body']);
    }

    public function testLogIsCleared(): void
    {
        $events = new DatabaseEventStore();
        $events->add([
            'created_at' => '2026-03-01 10:00:00',
            'form' => 'login',
            'outcome' => 'failed',
            'reason' => 'token rejected',
            'allowed' => false,
            'ip' => '',
            'path' => '/login',
        ]);

        $this->post('log', ['action' => 'clear_log']);

        self::assertSame(0, $events->eventCount());
    }

    private function get(string $tab): string
    {
        return $this->controller()->handle(['tab' => $tab], [], ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '203.0.113.10']);
    }

    /** @param array<string, mixed> $fields */
    private function post(string $tab, array $fields): string
    {
        $this->controller()->handle(['tab' => $tab], $fields, ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '203.0.113.10']);
        self::assertSame('addonmodules.php?module=turnstile_for_whmcs&tab=' . $tab, array_pop($this->redirects));

        return $this->get($tab);
    }

    private function controller(): Controller
    {
        return new Controller(
            $this->container,
            ['modulelink' => 'addonmodules.php?module=turnstile_for_whmcs'],
            function (string $address): void {
                $this->redirects[] = $address;
            },
        );
    }
}
