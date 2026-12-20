<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Http\ClientAreaResponder;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientAreaResponderTest extends TestCase
{
    #[DataProvider('referers')]
    public function testSendsTheVisitorBackToTheFormOfThisInstallation(string $referer, string $expected): void
    {
        $responder = new ClientAreaResponder(new FakePlatform());
        $request = Harness::post('/login', [], '/index.php', ['HTTP_REFERER' => $referer]);

        self::assertSame($expected, $responder->formAddress($request));
    }

    /** @return iterable<string, array{string, string}> */
    public static function referers(): iterable
    {
        yield 'form page' => ['https://billing.example.com/login', 'https://billing.example.com/login?turnstile=failed'];
        yield 'form page with a query' => [
            'https://billing.example.com/cart.php?a=checkout',
            'https://billing.example.com/cart.php?a=checkout&turnstile=failed',
        ];
        yield 'flag already set' => ['https://billing.example.com/login?turnstile=failed', 'https://billing.example.com/login?turnstile=failed'];
        yield 'flag set before another parameter' => [
            'https://billing.example.com/x.php?turnstile=failed&a=b',
            'https://billing.example.com/x.php?a=b&turnstile=failed',
        ];
        yield 'referer escaped by WHMCS' => [
            'https://billing.example.com/submitticket.php?step=2&amp;deptid=4',
            'https://billing.example.com/submitticket.php?step=2&deptid=4&turnstile=failed',
        ];
        yield 'no referer' => ['', 'https://billing.example.com/?turnstile=failed'];
        yield 'foreign referer' => ['https://evil.example.net/login', 'https://billing.example.com/?turnstile=failed'];
        yield 'look-alike host' => ['https://billing.example.com.evil.example.net/login', 'https://billing.example.com/?turnstile=failed'];
    }
}
