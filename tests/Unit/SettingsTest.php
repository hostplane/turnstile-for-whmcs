<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemorySettingsStore;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    private MemorySettingsStore $store;
    private Settings $settings;

    protected function setUp(): void
    {
        $this->store = new MemorySettingsStore();
        $this->settings = new Settings($this->store, new FakePlatform());
    }

    public function testReturnsDefaultsWhileNothingIsStored(): void
    {
        self::assertTrue($this->settings->bool('enabled'));
        self::assertSame(60, $this->settings->int('lookup_limit'));
        self::assertSame(['login'], $this->settings->list('fail_open_forms'));
        self::assertFalse($this->settings->isOperational());
    }

    public function testIsOperationalOnceBothKeysAreSet(): void
    {
        $this->settings->update(['site_key' => 'site', 'secret_key' => 'secret']);

        self::assertTrue($this->settings->isOperational());

        $this->settings->update(['enabled' => false]);

        self::assertFalse($this->settings->isOperational());
    }

    public function testStoresSecretsEncrypted(): void
    {
        $this->settings->update(['secret_key' => 'secret']);

        self::assertSame('enc:terces', $this->store->values['secret_key']);
        self::assertSame('secret', $this->settings->string('secret_key'));
    }

    public function testClampsIntegersToTheirRange(): void
    {
        $this->settings->update(['verify_timeout' => '600', 'lookup_window' => '-4', 'log_hourly_cap' => 'many']);

        self::assertSame(15, $this->settings->int('verify_timeout'));
        self::assertSame(10, $this->settings->int('lookup_window'));
        self::assertSame(120, $this->settings->int('log_hourly_cap'));
    }

    public function testRejectsUnknownEnumValues(): void
    {
        $this->settings->update(['widget_theme' => 'neon', 'widget_size' => 'compact']);

        self::assertSame('auto', $this->settings->string('widget_theme'));
        self::assertSame('compact', $this->settings->string('widget_size'));
    }

    public function testNormalisesListsFromTextAndArrays(): void
    {
        $this->settings->update(['hostnames' => " Shop.Example.com,\nexample.org  shop.example.com ", 'forms' => ['login', 'ticket']]);

        self::assertSame(['shop.example.com', 'example.org'], $this->settings->list('hostnames'));
        self::assertSame(['login', 'ticket'], $this->settings->list('forms'));
    }

    public function testIgnoresUnknownKeysOnUpdate(): void
    {
        $this->settings->update(['not_a_setting' => 'value']);

        self::assertSame([], $this->store->values);
    }

    public function testFallsBackToTheDefaultForCorruptStoredLists(): void
    {
        $this->store->values['fail_open_forms'] = 'not json';

        self::assertSame(['login'], $this->settings->list('fail_open_forms'));
    }

    public function testRejectsReadingAnUnknownSetting(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->settings->get('not_a_setting');
    }
}
