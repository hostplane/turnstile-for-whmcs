<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Storage;

use Illuminate\Database\Schema\Blueprint;
use WHMCS\Database\Capsule;

/**
 * Tables of the module: settings, the event log and the daily counters behind the statistics.
 */
final class Schema
{
    public const SETTINGS = 'mod_turnstile_settings';
    public const EVENTS = 'mod_turnstile_events';
    public const STATS = 'mod_turnstile_stats';

    public static function install(): void
    {
        $schema = Capsule::schema();
        if (!$schema->hasTable(self::SETTINGS)) {
            $schema->create(self::SETTINGS, static function (Blueprint $table): void {
                $table->string('setting', 64)->primary();
                $table->text('value');
            });
        }
        if (!$schema->hasTable(self::EVENTS)) {
            $schema->create(self::EVENTS, static function (Blueprint $table): void {
                $table->increments('id');
                $table->dateTime('created_at')->index();
                $table->string('form', 64);
                $table->string('outcome', 16);
                $table->string('reason', 191);
                $table->boolean('allowed')->default(false);
                $table->string('ip', 64)->default('');
                $table->string('path', 191)->default('');
            });
        }
        if (!$schema->hasTable(self::STATS)) {
            $schema->create(self::STATS, static function (Blueprint $table): void {
                $table->date('day');
                $table->string('form', 64);
                $table->string('outcome', 16);
                $table->unsignedInteger('total')->default(0);
                $table->primary(['day', 'form', 'outcome']);
            });
        }
    }

    public static function uninstall(): void
    {
        $schema = Capsule::schema();
        foreach ([self::SETTINGS, self::EVENTS, self::STATS] as $table) {
            $schema->dropIfExists($table);
        }
    }
}
