<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use PHPUnit\Framework\TestCase;

final class WidgetRendererTest extends TestCase
{
    public function testDescribesTheProtectedFormsToTheWidgetScript(): void
    {
        $harness = new Harness(['forms' => ['login', 'domain_check'], 'widget_size' => 'flexible']);

        $config = $harness->renderer->config(['activeLocale' => ['languageCode' => 'de']], []);

        self::assertNotNull($config);
        self::assertSame('site', $config['siteKey']);
        self::assertSame('de', $config['language']);
        self::assertSame('flexible', $config['size']);
        self::assertFalse($config['failed']);
        self::assertSame(['login', 'domain'], array_column($config['forms'], 'action'));
        self::assertTrue($config['forms'][1]['background']);
        self::assertSame('login', $config['cartLogin']['action']);
    }

    public function testLeavesTheCheckoutSignInAloneWhenTheLoginIsNotProtected(): void
    {
        $harness = new Harness(['forms' => ['contact']]);

        self::assertNull($harness->renderer->config([], [])['cartLogin'] ?? null);
    }

    public function testUsesTheSelectorSetForATheme(): void
    {
        $harness = new Harness(['forms' => ['login'], 'selector_overrides' => ['login' => 'form#theme-login']]);

        self::assertSame(['form#theme-login'], $harness->renderer->config([], [])['forms'][0]['selectors'] ?? null);
    }

    public function testFollowsTheBrowserLanguageWhenConfigured(): void
    {
        $harness = new Harness(['widget_language' => 'browser']);

        self::assertSame('auto', $harness->renderer->config(['activeLocale' => ['languageCode' => 'de']], [])['language'] ?? null);
    }

    public function testFlagsAFailedSubmissionAndTranslatesTheNotice(): void
    {
        $harness = new Harness();
        $harness->platform->language = 'german';

        $config = $harness->renderer->config([], ['turnstile' => 'failed']);

        self::assertTrue($config['failed'] ?? false);
        self::assertStringStartsWith('Die Sicherheitsprüfung', $config['notice'] ?? '');
    }

    public function testRendersNothingForExemptVisitorsOrWithoutKeys(): void
    {
        $exempt = new Harness();
        $exempt->platform->adminId = 1;
        $withoutKeys = new Harness(['site_key' => '']);

        self::assertSame('', $exempt->renderer->footer([], []));
        self::assertSame('', $exempt->renderer->head());
        self::assertSame('', $withoutKeys->renderer->footer([], []));
    }

    public function testWritesTheSettingsIntoTheScriptWithoutBreakingOutOfIt(): void
    {
        $harness = new Harness(['selector_overrides' => ['login' => 'form[data-x="</script><b>"]']]);

        $html = $harness->renderer->footer([], []);

        self::assertStringStartsWith('<script>', $html);
        self::assertStringEndsWith('</script>', $html);
        self::assertSame(1, substr_count($html, '</script>'));
        self::assertStringNotContainsString('/*CONFIG*/', $html);
        self::assertStringContainsString('"siteKey":"site"', $html);
    }
}
