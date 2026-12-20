<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Integration;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Storage\DatabaseSettingsStore;
use Hostplane\TurnstileForWhmcs\Storage\Schema;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use WHMCS\Database\Capsule;

final class DatabaseSettingsStoreTest extends DatabaseTestCase
{
    public function testSavedValuesAreReadBack(): void
    {
        $store = new DatabaseSettingsStore();
        $store->save(['site_key' => 'first', 'verify_timeout' => '5']);
        $store->save(['site_key' => 'second']);

        self::assertSame(['site_key' => 'second', 'verify_timeout' => '5'], $store->all());
    }

    public function testMissingTableReadsAsNoSettings(): void
    {
        Schema::uninstall();

        self::assertSame([], (new DatabaseSettingsStore())->all());
    }

    public function testSecretsAreNotStoredInPlainText(): void
    {
        $settings = new Settings(new DatabaseSettingsStore(), new FakePlatform());
        $settings->update(['site_key' => 'site', 'secret_key' => 'plain-secret']);

        $stored = (string) Capsule::table(Schema::SETTINGS)->where('setting', 'secret_key')->value('value');

        self::assertNotSame('', $stored);
        self::assertStringNotContainsString('plain-secret', $stored);
        self::assertSame('plain-secret', (new Settings(new DatabaseSettingsStore(), new FakePlatform()))->string('secret_key'));
    }
}
