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
 * WHMCS also finds a route that is spelled with repeated slashes or without the leading one, so
 * routes are compared in their normalised form.
 */
final class FormMatcher
{
    /** Scripts that query a registrar or a WHOIS server without a form of their own. */
    private const LOOKUP_SCRIPTS = ['whois.php'];

    /** Requests of the store API of WHMCS 9 that do the same as a form; Nexus Cart searches with it. */
    private const API_LOGIN_ROUTE = '/api/v2/user/session';
    private const API_CHECKOUT_ROUTE = '#^/api/v2/cart/[^/]+/checkout$#';
    private const API_LOOKUP_ROUTES = ['/api/v2/store/domain/availability', '/api/v2/store/domain/spotlight'];
    private const API_SUGGESTIONS_ROUTE = '/api/v2/store/domain/suggestions';

    /** Changes to a cart of the store API: WHMCS looks a domain up when it is added. */
    private const API_CART_ITEMS_ROUTE = '#^/api/v2/cart/[^/]+/items(/[^/]+/domain)?$#';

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
            || ($this->isCreation($request) && preg_grep(self::API_CART_ITEMS_ROUTE, $this->routes($request)) !== [])
            || array_filter(self::LOOKUP_SCRIPTS, fn (string $script): bool => $this->isLegacyScript($request, $script)) !== [];
    }

    private function matchBuiltIn(Request $request): ?string
    {
        $script = $request->script();

        if ($this->isRoute($request, '/login') || $this->isRoute($request, '/login/cart') || $this->isLegacyScript($request, 'dologin.php')) {
            return $this->isSubmitted($request, 'password') ? FormRegistry::LOGIN : null;
        }
        if ($this->isRoute($request, self::API_LOGIN_ROUTE) && $this->isCreation($request)) {
            return FormRegistry::LOGIN;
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
        // Without data the route only returns the address of the checkout page; the cart page of Nexus Cart asks for it.
        if (
            preg_grep(self::API_CHECKOUT_ROUTE, $this->routes($request)) !== []
            && $this->isCreation($request)
            && $request->carriesData()
        ) {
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
            || array_intersect(self::API_LOOKUP_ROUTES, $this->routes($request)) !== []
            // Read with GET the route returns the settings of the suggestions, not a lookup.
            || ($this->isRoute($request, self::API_SUGGESTIONS_ROUTE) && !$request->isRead())
            || ($script === 'cart.php' && ($request->hasValue('a', 'checkDomain') || $request->hasValue('a', 'domainoptions')))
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
        return in_array($route, $this->routes($request), true);
    }

    /**
     * Routes the request may ask WHMCS for: the path below the installation directory, with or
     * without the front controller, and the route parameter.
     *
     * @return list<string>
     */
    private function routes(Request $request): array
    {
        $routes = [(string) preg_replace('#^/index\.php(?=/)#', '', $this->relativePath($request))];
        foreach ($request->values('rp') as $value) {
            $routes[] = Request::normalizePath($value);
        }

        return $routes;
    }

    /** Whether the request creates something at its address, as opposed to reading or deleting it. */
    private function isCreation(Request $request): bool
    {
        return !$request->isRead() && $request->method() !== 'DELETE';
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
