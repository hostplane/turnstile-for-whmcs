<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs;

use Hostplane\TurnstileForWhmcs\Http\Request;

/**
 * Entry point for other modules and custom pages that protect a form of their own.
 *
 * Add the form under Addons > Turnstile for WHMCS > Forms with its CSS selector and leave the
 * request pattern empty; the widget is then added to the form in the client area. In the code that
 * handles the submission, load the module and verify the token:
 *
 *     require_once ROOTDIR . '/modules/addons/turnstile_for_whmcs/bootstrap.php';
 *
 *     if (!\Hostplane\TurnstileForWhmcs\Turnstile::verify('my-form')) {
 *         // refuse the submission
 *     }
 */
final class Turnstile
{
    /** Whether the form is protected at the moment: the module is active, configured and the form is known. */
    public static function protects(string $form): bool
    {
        return Module::container()->registry()->isProtected($form);
    }

    /**
     * Whether the request carries a valid token for the form. A form that is not protected passes,
     * so the calling code needs no knowledge of the module's state.
     *
     * @param string|null $token the token when the form sends it in a field of its own
     */
    public static function verify(string $form, ?string $token = null): bool
    {
        $request = Request::fromGlobals();

        return Module::container()->guard()->verify($form, $token ?? $request->token(), $request);
    }

    /** Site key of the widget, "" while the module is not operational. */
    public static function siteKey(): string
    {
        $settings = Module::container()->settings();

        return $settings->isOperational() ? $settings->string('site_key') : '';
    }
}
