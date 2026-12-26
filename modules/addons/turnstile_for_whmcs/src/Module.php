<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs;

/**
 * Module identity and the container shared by the module file, the hooks and the public facade.
 */
final class Module
{
    public const NAME = 'turnstile_for_whmcs';
    public const TITLE = 'Turnstile for WHMCS';
    public const VERSION = '1.0.1';

    /** Name of the form field the widget writes its token to. */
    public const TOKEN_FIELD = 'cf-turnstile-response';

    private static ?Container $container = null;

    public static function container(): Container
    {
        return self::$container ??= new Container();
    }

    /** Replaces the container; used by the tests. */
    public static function setContainer(?Container $container): void
    {
        self::$container = $container;
    }

    public static function path(string $relative = ''): string
    {
        return dirname(__DIR__) . ($relative !== '' ? '/' . ltrim($relative, '/') : '');
    }
}
