<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Integration;

use Hostplane\TurnstileForWhmcs\Storage\Schema;
use PHPUnit\Framework\TestCase;
use WHMCS\Database\Capsule;

/**
 * Runs the module's tables on an in-memory SQLite database.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        $capsule = new Capsule();
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->setAsGlobal();

        Schema::install();
    }
}
