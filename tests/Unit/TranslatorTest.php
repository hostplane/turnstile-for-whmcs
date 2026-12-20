<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    public function testTranslatesVisitorNoticesIntoTheClientAreaLanguage(): void
    {
        $harness = new Harness();
        $harness->platform->language = 'turkish';

        self::assertSame('Güvenlik doğrulaması tamamlanamadı. Lütfen tekrar deneyin.', $harness->translator->visitor('failed'));
    }

    public function testFallsBackToEnglishForUnknownLanguagesAndKeys(): void
    {
        $harness = new Harness();
        $harness->platform->language = 'klingon';

        self::assertStringStartsWith('The security check', $harness->translator->visitor('failed'));
        self::assertSame('Settings', $harness->translator->admin('tab.settings', 'german'));
        self::assertSame('no.such.key', $harness->translator->admin('no.such.key'));
    }

    public function testPrefersATextFromTheWhmcsLanguageOverrides(): void
    {
        $harness = new Harness();
        $harness->platform->translations['turnstileForWhmcs.failed'] = 'Please confirm you are human.';

        self::assertSame('Please confirm you are human.', $harness->translator->visitor('failed'));
    }

    public function testDoesNotLoadFilesOutsideTheLanguageDirectory(): void
    {
        $harness = new Harness();
        $harness->platform->language = '../../hooks';

        self::assertStringStartsWith('The security check', $harness->translator->visitor('failed'));
    }

    public function testEveryLanguageFileDefinesOnlyKnownKeys(): void
    {
        $directory = dirname(__DIR__, 2) . '/modules/addons/turnstile_for_whmcs/lang';
        $known = array_keys(self::load($directory . '/english.php'));

        foreach (glob($directory . '/*.php') ?: [] as $file) {
            self::assertSame([], array_diff(array_keys(self::load($file)), $known), basename($file));
        }
    }

    /** @return array<string, string> */
    private static function load(string $file): array
    {
        $_LANG = [];
        include $file;

        return $_LANG;
    }
}
