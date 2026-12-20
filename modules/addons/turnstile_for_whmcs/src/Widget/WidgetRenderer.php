<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Widget;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Guard;
use Hostplane\TurnstileForWhmcs\Http\ClientAreaResponder;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\I18n\Translator;
use Hostplane\TurnstileForWhmcs\Module;

/**
 * Client area output: the widget script, written into the page footer with its settings, adds the
 * widget to the protected forms it finds in the page. The script and the style sheet are inlined,
 * so they load wherever the installation serves its pages from.
 */
final class WidgetRenderer
{
    /** Sign-in of existing customers on the checkout page: a button whose script posts to /login/cart. */
    private const CART_LOGIN = ['button' => '#btnExistingLogin', 'message' => '#existingLoginMessage'];

    private const CONFIG_PLACEHOLDER = '/*CONFIG*/{}';

    public function __construct(
        private readonly Settings $settings,
        private readonly FormRegistry $registry,
        private readonly Guard $guard,
        private readonly Translator $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $vars  template variables of the page
     * @param array<string, mixed> $query query string of the request
     */
    public function footer(array $vars, array $query): string
    {
        $config = $this->config($vars, $query);
        if ($config === null) {
            return '';
        }
        $json = (string) json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        $script = (string) file_get_contents(Module::path('assets/widget.js'));

        return '<script>' . str_replace(self::CONFIG_PLACEHOLDER, $json, $script) . '</script>';
    }

    public function head(): string
    {
        if ($this->registry->protected() === [] || $this->guard->isExempt()) {
            return '';
        }

        return '<style>' . trim((string) file_get_contents(Module::path('assets/widget.css'))) . '</style>';
    }

    /**
     * @param array<string, mixed> $vars
     * @param array<string, mixed> $query
     * @return array<string, mixed>|null settings of the widget script, null when the page needs none
     */
    public function config(array $vars, array $query): ?array
    {
        $protected = $this->registry->protected();
        if ($protected === [] || $this->guard->isExempt()) {
            return null;
        }
        $forms = [];
        foreach ($protected as $form) {
            $forms[] = [
                'id' => $form->id,
                'selectors' => $form->selectors,
                'anchor' => $form->anchor,
                'background' => $form->background,
                'action' => $form->action,
            ];
        }
        $login = $protected[FormRegistry::LOGIN] ?? null;

        return [
            'siteKey' => $this->settings->string('site_key'),
            'tokenField' => Module::TOKEN_FIELD,
            'language' => $this->language($vars),
            'theme' => $this->settings->string('widget_theme'),
            'size' => $this->settings->string('widget_size'),
            'appearance' => $this->settings->string('widget_appearance'),
            'backgroundAppearance' => $this->settings->string('background_appearance'),
            'alignment' => $this->settings->string('widget_alignment'),
            'failed' => ($query[ClientAreaResponder::FAILED_FLAG] ?? '') === ClientAreaResponder::FAILED_VALUE,
            'notice' => $this->translator->visitor('failed'),
            'forms' => $forms,
            'backgroundVerified' => $this->guard->isSessionVerified(),
            'verifyField' => Request::SESSION_VERIFICATION_FIELD,
            'cartLogin' => $login !== null ? self::CART_LOGIN + ['action' => $login->action] : null,
        ];
    }

    /**
     * Language of the widget: the client area language, or "auto" to let Cloudflare follow the browser.
     *
     * @param array<string, mixed> $vars
     */
    private function language(array $vars): string
    {
        if ($this->settings->string('widget_language') !== 'client') {
            return 'auto';
        }
        $locale = is_array($vars['activeLocale'] ?? null) ? $vars['activeLocale'] : [];
        $code = strtolower((string) ($locale['languageCode'] ?? ''));

        return preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $code) === 1 ? $code : 'auto';
    }
}
