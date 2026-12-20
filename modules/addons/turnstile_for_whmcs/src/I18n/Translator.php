<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\I18n;

use Hostplane\TurnstileForWhmcs\Platform\Platform;

/**
 * Texts of the module. The language files in lang/ hold the admin interface and the two notices a
 * visitor can see; a language file may be partial, missing keys fall back to English.
 *
 * A visitor notice can also be set in the WHMCS language overrides (lang/overrides) under the
 * key "turnstileForWhmcs.<name>", which wins over the module's own text.
 */
final class Translator
{
    private const OVERRIDE_PREFIX = 'turnstileForWhmcs.';
    private const FALLBACK = 'english';

    /** @var array<string, array<string, string>> */
    private array $catalogues = [];

    public function __construct(private readonly Platform $platform, private readonly string $directory)
    {
    }

    /** Text of the admin interface; WHMCS passes the admin's language to the module. */
    public function admin(string $key, string $language = self::FALLBACK): string
    {
        return $this->catalogue($language)[$key] ?? $this->catalogue(self::FALLBACK)[$key] ?? $key;
    }

    /** Notice shown to a visitor, in the client area language. */
    public function visitor(string $name): string
    {
        $key = 'visitor.' . $name;

        return $this->platform->translate(self::OVERRIDE_PREFIX . $name)
            ?? $this->catalogue($this->platform->language())[$key]
            ?? $this->catalogue(self::FALLBACK)[$key]
            ?? $key;
    }

    /** @return array<string, string> */
    private function catalogue(string $language): array
    {
        $language = (string) preg_replace('/[^a-z0-9_-]/', '', strtolower($language));
        if (!isset($this->catalogues[$language])) {
            $file = $this->directory . '/' . $language . '.php';
            $_LANG = [];
            if ($language !== '' && is_file($file)) {
                include $file;
            }
            $this->catalogues[$language] = array_map('strval', $_LANG);
        }

        return $this->catalogues[$language];
    }
}
