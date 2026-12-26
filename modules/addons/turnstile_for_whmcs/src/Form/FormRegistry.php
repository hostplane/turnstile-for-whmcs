<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Form;

use Hostplane\TurnstileForWhmcs\Config\Settings;

/**
 * The forms the module knows: the public WHMCS forms and the custom forms added in the settings.
 *
 * The built-in selectors match the markup of the Six, Twenty-One and Nexus templates and the
 * Standard Cart and Nexus Cart order forms. The language and currency chooser in the footer is a GET
 * form with the address of the current page, so selectors that look for a page name leave out GET
 * forms. A theme with different markup sets its own selector in the settings ("selector_overrides").
 */
final class FormRegistry
{
    public const LOGIN = 'login';
    public const REGISTER = 'register';
    public const PASSWORD_RESET = 'password_reset';
    public const CHECKOUT = 'checkout';
    public const CONTACT = 'contact';
    public const TICKET = 'ticket';
    public const DOMAIN_CHECK = 'domain_check';
    public const DOMAIN_TRANSFER = 'domain_transfer';

    /** Widget actions accept letters, digits, "_" and "-", up to 32 characters. */
    private const ACTION_MAX_LENGTH = 32;

    /** @var array<string, ProtectedForm>|null */
    private ?array $forms = null;

    public function __construct(private readonly Settings $settings)
    {
    }

    /** @return array<string, ProtectedForm> */
    public static function builtIn(): array
    {
        $forms = [
            new ProtectedForm(
                self::LOGIN,
                'login',
                ['form.login-form', 'form[action$="/login"]', 'form[action*="dologin.php"]:not([method="get"])'],
            ),
            // Sites that rewrite their addresses change the action; the hidden field stays.
            new ProtectedForm(
                self::REGISTER,
                'register',
                ['form[action*="register.php"]:not([method="get"])', 'form#frmCheckout:has(input[name="register"])'],
            ),
            new ProtectedForm(
                self::PASSWORD_RESET,
                'password_reset',
                ['form[action$="/password/reset"]', 'form[action$="pwreset.php"]'],
            ),
            // The order button sits in nested containers; the widget goes right above it.
            new ProtectedForm(self::CHECKOUT, 'checkout', ['form#frmCheckout[action*="checkout"]'], '#btnCompleteOrder'),
            new ProtectedForm(self::CONTACT, 'contact', ['form[action*="contact.php"]:not([method="get"])']),
            new ProtectedForm(
                self::TICKET,
                'ticket',
                ['form[action*="submitticket.php?step=3"]:not([method="get"])', 'form[action$="?step=3"][enctype="multipart/form-data"]'],
            ),
            // Nexus Cart searches from script applications, not from forms.
            new ProtectedForm(
                self::DOMAIN_CHECK,
                'domain',
                [
                    'form#frmDomainChecker',
                    'form#frmProductDomain',
                    '#nexus-root[data-app="domain-module"]',
                    '#nexus-root[data-app="product-config-module"]',
                ],
                '',
                true,
            ),
            new ProtectedForm(self::DOMAIN_TRANSFER, 'domain', ['form#frmDomainTransfer'], '', true),
        ];

        return array_column($forms, null, 'id');
    }

    /** @return array<string, ProtectedForm> every known form, enabled or not */
    public function all(): array
    {
        if ($this->forms !== null) {
            return $this->forms;
        }
        $overrides = $this->settings->json('selector_overrides');
        $this->forms = [];
        foreach (self::builtIn() as $id => $form) {
            $selector = trim((string) ($overrides[$id] ?? ''));
            $this->forms[$id] = $selector === '' ? $form : new ProtectedForm(
                $form->id,
                $form->action,
                [$selector],
                '',
                $form->background,
            );
        }
        foreach ($this->settings->json('custom_forms') as $custom) {
            $form = self::customForm((array) $custom);
            if ($form !== null && !isset($this->forms[$form->id])) {
                $this->forms[$form->id] = $form;
            }
        }

        return $this->forms;
    }

    public function get(string $id): ?ProtectedForm
    {
        return $this->all()[$id] ?? null;
    }

    /** Whether the form is protected: the module is operational and the form is switched on. */
    public function isProtected(string $id): bool
    {
        $form = $this->get($id);
        if ($form === null || !$this->settings->isOperational()) {
            return false;
        }

        return $form->custom || in_array($id, $this->settings->list('forms'), true);
    }

    /** @return array<string, ProtectedForm> */
    public function protected(): array
    {
        return array_filter($this->all(), fn (ProtectedForm $form): bool => $this->isProtected($form->id));
    }

    /**
     * Builds a custom form from its stored fields, or null when a required field is missing.
     *
     * @param array<string, mixed> $fields
     */
    public static function customForm(array $fields): ?ProtectedForm
    {
        $id = self::slug((string) ($fields['id'] ?? ''));
        $selector = trim((string) ($fields['selector'] ?? ''));
        if ($id === '' || $selector === '') {
            return null;
        }

        return new ProtectedForm(
            $id,
            substr($id, 0, self::ACTION_MAX_LENGTH),
            [$selector],
            '',
            false,
            trim((string) ($fields['path'] ?? '')),
            true,
        );
    }

    public static function slug(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9_-]+/', '-', strtolower(trim($value))), '-');
    }
}
