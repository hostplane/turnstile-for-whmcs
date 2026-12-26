<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Http\FormMatcher;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemorySettingsStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormMatcherTest extends TestCase
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     */
    #[DataProvider('requests')]
    public function testRecognisesTheSubmittedForm(string $method, string $uri, string $script, array $query, array $body, ?string $expected): void
    {
        self::assertSame($expected, $this->matcher()->match(self::request($method, $uri, $script, $query, $body)));
    }

    /** @return iterable<string, array{string, string, string, array<string, mixed>, array<string, mixed>, ?string}> */
    public static function requests(): iterable
    {
        yield 'login page shown' => ['GET', '/login', '/index.php', [], [], null];
        yield 'login submitted' => ['POST', '/login', '/index.php', [], ['username' => 'a', 'password' => 'b'], 'login'];
        yield 'login with index.php path' => ['POST', '/index.php/login', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login with route parameter' => ['POST', '/index.php?rp=/login', '/index.php', ['rp' => '/login'], ['password' => 'b'], 'login'];
        yield 'login sent as GET with the field' => ['GET', '/login?password=b', '/index.php', ['password' => 'b'], [], 'login'];
        yield 'checkout sign-in' => ['POST', '/login/cart', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login with a doubled leading slash' => ['POST', '//login', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login with three leading slashes' => ['POST', '///login?x=1', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login with an absolute address' => ['POST', 'https://example.com/login', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login through dot segments' => ['POST', '/x/.././login/', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'checkout sign-in with a doubled slash' => ['POST', '/login//cart', '/index.php', [], ['password' => 'b'], 'login'];
        yield 'login route without its leading slash' => ['POST', '/index.php?rp=login', '/index.php', ['rp' => 'login'], ['password' => 'b'], 'login'];
        yield 'login route with doubled slashes' => ['POST', '/index.php?rp=//login', '/index.php', ['rp' => '//login/'], ['password' => 'b'], 'login'];
        yield 'login handler with a doubled slash' => ['POST', '//dologin.php', '//dologin.php', [], ['password' => 'b'], 'login'];
        yield 'login through the store API' => ['POST', '/api/v2/user/session', '/index.php', [], [], 'login'];
        yield 'session read through the store API' => ['GET', '/api/v2/user/session', '/index.php', [], [], null];
        yield 'sign-out through the store API' => ['DELETE', '/api/v2/user/session', '/index.php', [], [], null];
        yield 'legacy login handler' => ['POST', '/dologin.php', '/dologin.php', [], ['password' => 'b'], 'login'];
        yield 'admin login handler' => ['POST', '/admin/dologin.php', '/admin/dologin.php', [], ['password' => 'b'], null];
        yield 'another route ending in login' => ['POST', '/admin/client/54/login', '/index.php', [], ['password' => 'b'], null];
        yield 'password reset shown' => ['GET', '/password/reset', '/index.php', [], [], null];
        yield 'password reset submitted' => ['POST', '/password/reset', '/index.php', [], ['email' => 'a@example.com'], 'password_reset'];
        yield 'registration shown' => ['GET', '/register.php', '/register.php', [], [], null];
        yield 'registration submitted' => ['POST', '/register.php', '/register.php', [], ['register' => 'true'], 'register'];
        yield 'cart viewed' => ['GET', '/cart.php?a=view', '/cart.php', ['a' => 'view'], [], null];
        yield 'checkout shown' => ['GET', '/cart.php?a=checkout', '/cart.php', ['a' => 'checkout'], [], null];
        yield 'checkout submitted' => ['POST', '/cart.php?a=checkout', '/cart.php', ['a' => 'checkout'], ['checkout' => 'true'], 'checkout'];
        yield 'checkout submitted as GET' => ['GET', '/cart.php?a=checkout&submit=1', '/cart.php', ['a' => 'checkout', 'submit' => '1'], [], 'checkout'];
        yield 'checkout address asked from the store API' => ['POST', '/api/v2/cart/1f0c/checkout', '/index.php', [], [], null];
        yield 'checkout through the store API' => ['POST', '/api/v2/cart/1f0c/checkout', '/index.php', [], ['email' => 'a@example.com'], 'checkout'];
        yield 'checkout data read through the store API' => ['GET', '/api/v2/cart/1f0c/checkout', '/index.php', [], [], null];
        yield 'contact shown' => ['GET', '/contact.php', '/contact.php', [], [], null];
        yield 'contact submitted' => ['POST', '/contact.php', '/contact.php', [], ['action' => 'send'], 'contact'];
        yield 'ticket department chosen' => ['POST', '/submitticket.php?step=2', '/submitticket.php', ['step' => '2'], [], null];
        yield 'ticket submitted' => ['POST', '/submitticket.php?step=3', '/submitticket.php', ['step' => '3'], [], 'ticket'];
        yield 'ticket step written as 03' => ['POST', '/submitticket.php?step=03', '/submitticket.php', ['step' => '03'], [], 'ticket'];
        yield 'ticket step written as 3.0' => ['POST', '/submitticket.php', '/submitticket.php', [], ['step' => ' 3.0'], 'ticket'];
        yield 'domain search' => ['POST', '/domain/check', '/index.php', [], ['domain' => 'example.com'], 'domain_check'];
        yield 'domain search with route parameter' => ['POST', '/index.php?rp=/domain/check', '/index.php', ['rp' => '/domain/check'], [], 'domain_check'];
        yield 'domain search with a doubled slash' => ['POST', '/domain//check', '/index.php', [], ['domain' => 'example.com'], 'domain_check'];
        yield 'store API spotlight' => ['GET', '/api/v2/store//domain/spotlight', '/index.php', [], [], 'domain_check'];
        yield 'legacy domain options' => ['POST', '/cart.php', '/cart.php', [], ['a' => 'domainoptions'], 'domain_check'];
        yield 'store API availability' => [
            'GET',
            '/api/v2/store/domain/availability?domain=example.com',
            '/index.php',
            ['domain' => 'example.com'],
            [],
            'domain_check',
        ];
        yield 'store API suggestions' => [
            'POST',
            '/index.php?rp=/api/v2/store/domain/suggestions',
            '/index.php',
            ['rp' => '/api/v2/store/domain/suggestions'],
            [],
            'domain_check',
        ];
        yield 'store API suggestion settings' => ['GET', '/api/v2/store/domain/suggestions', '/index.php', [], [], null];
        yield 'store API pricing' => ['GET', '/api/v2/store/domain/pricing', '/index.php', [], [], null];
        yield 'legacy domain search' => ['POST', '/cart.php', '/cart.php', [], ['a' => 'checkDomain'], 'domain_check'];
        yield 'domain transfer' => ['POST', '/cart.php', '/cart.php', [], ['a' => 'addDomainTransfer'], 'domain_transfer'];
        yield 'client area page' => ['GET', '/clientarea.php', '/clientarea.php', [], [], null];
    }

    #[DataProvider('storeApiCheckouts')]
    public function testRecognisesACheckoutThroughTheStoreApiByItsData(string $uri, string $body, ?string $expected): void
    {
        // WHMCS adds the language to the query variables of a visitor who has none in the session.
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $uri, 'SCRIPT_NAME' => '/index.php', 'CONTENT_TYPE' => 'application/json'],
            ['rp' => '/api/v2/cart/1f0c/checkout', 'language' => 'english'],
            input: 'data:text/plain,' . rawurlencode($body),
        );

        self::assertSame($expected, $this->matcher()->match($request));
    }

    /** @return iterable<string, array{string, string, ?string}> */
    public static function storeApiCheckouts(): iterable
    {
        yield 'no body' => ['/api/v2/cart/1f0c/checkout', '', null];
        yield 'null, as Nexus Cart sends it' => ['/api/v2/cart/1f0c/checkout', 'null', null];
        yield 'an empty object' => ['/api/v2/cart/1f0c/checkout', "{}\n", null];
        yield 'an empty list' => ['/index.php?rp=/api/v2/cart/1f0c/checkout', '[]', null];
        yield 'customer data' => ['/api/v2/cart/1f0c/checkout', '{"paymentmethod":"stripe"}', 'checkout'];
        yield 'customer data after white space' => ['/index.php?rp=/api/v2/cart/1f0c/checkout', str_repeat(' ', 9000) . '{"a":1}', 'checkout'];
        yield 'data in the query string' => ['/api/v2/cart/1f0c/checkout?paymentmethod=stripe', '', 'checkout'];
    }

    public function testRecognisesFormsOfAnInstallationInASubfolder(): void
    {
        $matcher = $this->matcher([], '/billing');

        self::assertSame('login', $matcher->match(self::request('POST', '/billing/dologin.php', '/billing/dologin.php', [], ['password' => 'b'])));
        self::assertNull($matcher->match(self::request('POST', '/billing/admin/dologin.php', '/billing/admin/dologin.php', [], ['password' => 'b'])));
        self::assertSame('login', $matcher->match(self::request('POST', '//billing//login', '/billing/index.php', [], ['password' => 'b'])));
    }

    public function testRecognisesCustomFormsByTheirRequestPattern(): void
    {
        $matcher = $this->matcher([
            ['id' => 'quote', 'selector' => 'form#quote', 'path' => '/index.php?m=quotes*'],
            ['id' => 'callback', 'selector' => 'form#callback', 'path' => 'modules/addons/callback/*.php'],
            ['id' => 'own-code', 'selector' => 'form#own', 'path' => ''],
        ], '/billing');

        self::assertSame('quote', $matcher->match(self::request('POST', '/billing/index.php?m=quotes&action=send', '/billing/index.php')));
        $path = '/billing/modules/addons/callback/send.php';

        self::assertSame('callback', $matcher->match(self::request('POST', $path, $path)));
        self::assertNull($matcher->match(self::request('GET', '/billing/index.php?m=quotes', '/billing/index.php')));
        self::assertNull($matcher->match(self::request('POST', '/billing/index.php?m=other', '/billing/index.php')));
    }

    public function testCountsDomainFormsAndWhoisAsLookups(): void
    {
        $matcher = $this->matcher();
        $whois = self::request('GET', '/whois.php?domain=example.com', '/whois.php');
        $adminWhois = self::request('GET', '/admin/whois.php?domain=example.com', '/admin/whois.php');

        self::assertTrue($matcher->isLookup(self::request('POST', '/domain/check', '/index.php'), 'domain_check'));
        self::assertTrue($matcher->isLookup($whois, null));
        self::assertTrue($matcher->isLookup(self::request('POST', '/api/v2/cart/1f0c/items', '/index.php'), null));
        self::assertTrue($matcher->isLookup(self::request('POST', '/api/v2/cart/1f0c/items/2/domain', '/index.php'), null));
        self::assertFalse($matcher->isLookup(self::request('GET', '/api/v2/cart/1f0c', '/index.php'), null));
        self::assertFalse($matcher->isLookup($adminWhois, null));
        self::assertFalse($matcher->isLookup(self::request('POST', '/login', '/index.php'), 'login'));
    }

    /** @param list<array<string, string>> $customForms */
    private function matcher(array $customForms = [], string $basePath = ''): FormMatcher
    {
        $settings = new Settings(new MemorySettingsStore(), new FakePlatform());
        $settings->update(['custom_forms' => $customForms]);

        return new FormMatcher(new FormRegistry($settings), $basePath);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     */
    private static function request(string $method, string $uri, string $script, array $query = [], array $body = []): Request
    {
        return new Request(['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'SCRIPT_NAME' => $script], $query, $body, $query + $body);
    }
}
