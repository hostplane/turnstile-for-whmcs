<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Integration;

use Hostplane\TurnstileForWhmcs\Storage\Schema;
use WHMCS\Database\Capsule;

final class SchemaTest extends DatabaseTestCase
{
    public function testInstallCreatesEveryTable(): void
    {
        foreach ([Schema::SETTINGS, Schema::EVENTS, Schema::STATS] as $table) {
            self::assertTrue(Capsule::schema()->hasTable($table), $table);
        }
    }

    public function testInstallKeepsExistingData(): void
    {
        Capsule::table(Schema::SETTINGS)->insert(['setting' => 'site_key', 'value' => 'site']);

        Schema::install();

        self::assertSame('site', Capsule::table(Schema::SETTINGS)->where('setting', 'site_key')->value('value'));
    }

    public function testUninstallDropsEveryTable(): void
    {
        Schema::uninstall();

        foreach ([Schema::SETTINGS, Schema::EVENTS, Schema::STATS] as $table) {
            self::assertFalse(Capsule::schema()->hasTable($table), $table);
        }
    }
}
