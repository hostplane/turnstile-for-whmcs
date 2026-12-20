<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Form;

/**
 * A form the module can protect.
 */
final class ProtectedForm
{
    /**
     * @param string       $id         name used in the settings, the log and the statistics
     * @param string       $action     widget action; Cloudflare returns it with the verification,
     *                                 which ties a token to the form it was solved on
     * @param list<string> $selectors  CSS selectors that find the form in a client area page
     * @param string       $anchor     selector, inside the form, of the element the widget is placed above
     * @param bool         $background whether the form is sent by a script in several requests; a solved
     *                                 check is then kept in the session instead of asked for each request
     * @param string       $path       request pattern of a custom form ("" for built-in forms and for
     *                                 forms that verify the token in their own code)
     * @param bool         $custom     whether the form was added in the settings
     */
    public function __construct(
        public readonly string $id,
        public readonly string $action,
        public readonly array $selectors,
        public readonly string $anchor = '',
        public readonly bool $background = false,
        public readonly string $path = '',
        public readonly bool $custom = false,
    ) {
    }
}
