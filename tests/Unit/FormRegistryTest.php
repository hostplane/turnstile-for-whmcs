<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use PHPUnit\Framework\TestCase;

final class FormRegistryTest extends TestCase
{
    public function testBuiltInActionsFitCloudflaresLimits(): void
    {
        foreach (FormRegistry::builtIn() as $id => $form) {
            self::assertSame($id, $form->id);
            self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{1,32}$/', $form->action);
            self::assertNotSame([], $form->selectors);
        }
    }

    public function testOnlySelectedFormsAreProtected(): void
    {
        $registry = (new Harness(['forms' => ['login', 'contact']]))->registry;

        self::assertTrue($registry->isProtected('login'));
        self::assertFalse($registry->isProtected('checkout'));
        self::assertFalse($registry->isProtected('unknown'));
        self::assertSame(['login', 'contact'], array_keys($registry->protected()));
    }

    public function testNothingIsProtectedWhileTheModuleIsSwitchedOff(): void
    {
        $registry = (new Harness(['enabled' => false, 'forms' => ['login']]))->registry;

        self::assertFalse($registry->isProtected('login'));
        self::assertSame([], $registry->protected());
    }

    public function testSelectorOverrideReplacesTheBuiltInSelectors(): void
    {
        $registry = (new Harness(['selector_overrides' => ['login' => ' form#custom-login ', 'contact' => '']]))->registry;

        self::assertSame(['form#custom-login'], $registry->get('login')?->selectors);
        self::assertSame(FormRegistry::builtIn()['contact']->selectors, $registry->get('contact')?->selectors);
    }

    public function testCustomFormsAreAlwaysProtected(): void
    {
        $registry = (new Harness([
            'forms' => [],
            'custom_forms' => [['id' => 'Callback Request', 'selector' => 'form#callback', 'path' => '/callback.php']],
        ]))->registry;

        $form = $registry->get('callback-request');

        self::assertNotNull($form);
        self::assertTrue($form->custom);
        self::assertSame('/callback.php', $form->path);
        self::assertTrue($registry->isProtected('callback-request'));
    }

    public function testCustomFormCannotReplaceABuiltInForm(): void
    {
        $registry = (new Harness(['custom_forms' => [['id' => 'login', 'selector' => 'form#other', 'path' => '/other.php']]]))->registry;

        self::assertFalse($registry->get('login')?->custom);
    }

    public function testIncompleteCustomFormIsIgnored(): void
    {
        self::assertNull(FormRegistry::customForm(['id' => 'callback', 'selector' => ' ']));
        self::assertNull(FormRegistry::customForm(['id' => '!!!', 'selector' => 'form']));
    }

    public function testSlug(): void
    {
        self::assertSame('callback-request_2', FormRegistry::slug('  Callback  Request_2! '));
    }
}
