<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Form\ProtectedForm;

/**
 * Recognises the form a request submits.
 *
 * WHMCS accepts form fields in the query string as well as in the body, so a built-in form is
 * recognised by its fields whatever the request method. Only the pages that show their form on GET
 * (login, password reset) are matched when they are actually submitted. Routed pages are matched
 * in each URL mode WHMCS offers: rewritten paths, "index.php/route" and "index.php?rp=/route".
 */
final class FormMatcher
{
    /** Scripts that query a registrar or a WHOIS server without a form of their own. */
    private const LOOKUP_SCRIPTS = ['whois.php'];

    /** Lookups of the store API of WHMCS 9, which Nexus Cart searches with. */
    private const STORE_AVAILABILITY_ROUTE = '/api/v2/store/domain/availability';
    private const STORE_SUGGESTIONS_ROUTE = '/api/v2/store/domain/suggestions';

    /**
     * @param string $basePath path of the WHMCS installation below the web root, for example "/billing"
     */
    public function __construct(private readonly FormRegistry $registry, private readonly string $basePath = '')
    {
    }

    /** Id of the form the request submits, or null. */
    public function match(Request $request): ?string
    {
        return $this->matchBuiltIn($request) ?? $this->matchCustom($request);
    }

    /** Whether the request is a domain lookup, which counts towards the lookup limit. */
    public function isLookup(Request $request, ?string $form): bool
    {
        return in_array($form, [FormRegistry::DOMAIN_CHECK, FormRegistry::DOMAIN_TRANSFER], true)
            || array_filter(self::LOOKUP_SCRIPTS, fn (string $script): bool => $this->isLegacyScript($request, $script)) !== [];
    }

    private function matchBuiltIn(Request $request): ?string
    {
        $script = $request->script();

        if ($this->isRoute($request, '/login') || $this->isRoute($request, '/login/cart') || $this->isLegacyScript($request, 'dologin.php')) {
            return $this->isSubmitted($request, 'password') ? FormRegistry::LOGIN : null;
        }
        if ($this->isRoute($request, '/password/reset') || $this->isLegacyScript($request, 'pwreset.php')) {
            return $this->isSubmitted($request, 'email') ? FormRegistry::PASSWORD_RESET : null;
        }
        if ($script === 'register.php' && $request->has('register')) {
            return FormRegistry::REGISTER;
        }
        // Standard Cart submits the order with "checkout"; older order forms send "submit" instead.
        if ($script === 'cart.php' && $request->hasValue('a', 'checkout') && ($request->has('checkout') || $request->has('submit'))) {
            return FormRegistry::CHECKOUT;
        }
        if ($script === 'contact.php' && $request->hasValue('action', 'send')) {
            return FormRegistry::CONTACT;
        }
        if ($script === 'submitticket.php' && $this->isStep($request, 3)) {
            return FormRegistry::TICKET;
        }
        if (
            $this->isRoute($request, '/domain/check')
            || $this->isRoute($request, self::STORE_AVAILABILITY_ROUTE)
            // Read with GET the route returns the settings of the suggestions, not a lookup.
            || ($this->isRoute($request, self::STORE_SUGGESTIONS_ROUTE) && !$request->isRead())
            || ($script === 'cart.php' && $request->hasValue('a', 'checkDomain'))
        ) {
            return FormRegistry::DOMAIN_CHECK;
        }
        if ($script === 'cart.php' && $request->hasValue('a', 'addDomainTransfer')) {
            return FormRegistry::DOMAIN_TRANSFER;
        }

        return null;
    }

    private function matchCustom(Request $request): ?string
    {
        if ($request->isRead()) {
            return null;
        }
        $path = $this->relativePath($request);
        $query = $request->queryString();
        foreach ($this->registry->all() as $form) {
            if ($form->custom && $form->path !== '' && $this->matchesPattern($form, $path, $query)) {
                return $form->id;
            }
        }

        return null;
    }

    private function matchesPattern(ProtectedForm $form, string $path, string $query): bool
    {
        $pattern = '/' . ltrim($form->path, '/');
        $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#i';

        return preg_match($regex, $path) === 1 || ($query !== '' && preg_match($regex, $path . '?' . $query) === 1);
    }

    private function isRoute(Request $request, string $route): bool
    {
        // The route follows the installation directory, with or without the front controller.
        $path = $this->relativePath($request);
        if ($path === $route || $path === '/index.php' . $route) {
            return true;
        }
        foreach ($request->values('rp') as $value) {
            if (rtrim($value, '/') === $route) {
                return true;
            }
        }

        return false;
    }

    /** Whether the request targets a script in the installation root; the admin folder has files of the same names. */
    private function isLegacyScript(Request $request, string $name): bool
    {
        return $request->scriptName() === $this->basePath . '/' . $name;
    }

    /** Whether a page that shows its form on GET is being submitted: another method, or the field is sent. */
    private function isSubmitted(Request $request, string $field): bool
    {
        return !$request->isRead() || $request->has($field);
    }

    /** A step number may reach WHMCS as "03", "3.0" or " 3" and is still read as step 3. */
    private function isStep(Request $request, int $number): bool
    {
        foreach ($request->values('step') as $value) {
            $value = trim($value);
            if ((int) $value === $number || (is_numeric($value) && (float) $value === (float) $number)) {
                return true;
            }
        }

        return false;
    }

    private function relativePath(Request $request): string
    {
        $path = $request->path();
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath . '/')) {
            $path = substr($path, strlen($this->basePath));
        }

        return $path === '' ? '/' : $path;
    }
}
