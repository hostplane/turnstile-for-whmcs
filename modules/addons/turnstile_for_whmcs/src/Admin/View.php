<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Admin;

use Hostplane\TurnstileForWhmcs\Diagnostics\Status;
use Hostplane\TurnstileForWhmcs\I18n\Translator;

/**
 * Renders the admin templates in views/ and gives them their helpers.
 */
final class View
{
    private const STATUS_CLASSES = [
        'ok' => 'label-success',
        'info' => 'label-info',
        'warning' => 'label-warning',
        'error' => 'label-danger',
    ];

    /**
     * @param array<string, string> $language texts WHMCS loaded for the administrator's language
     */
    public function __construct(
        private readonly string $directory,
        private readonly string $moduleLink,
        private readonly Translator $translator,
        private readonly array $language,
        private readonly string $csrfToken,
    ) {
    }

    /** @param array<string, mixed> $data variables of the template */
    public function render(string $template, array $data = []): string
    {
        $view = $this;
        extract($data, EXTR_SKIP);
        ob_start();
        include $this->directory . '/' . $template . '.php';

        return (string) ob_get_clean();
    }

    /** Text of a language key, with values inserted, escaped for HTML. */
    public function t(string $key, string|int ...$arguments): string
    {
        return $this->e($this->text($key, ...$arguments));
    }

    /** Text of a language key that carries its own markup; the inserted values are escaped. */
    public function html(string $key, string|int ...$arguments): string
    {
        return $this->text($key, ...array_map(fn ($argument): string => $this->e((string) $argument), $arguments));
    }

    public function text(string $key, string|int ...$arguments): string
    {
        $text = $this->language[$key] ?? $this->translator->admin($key);

        return $arguments === [] ? $text : vsprintf($text, $arguments);
    }

    public function has(string $key): bool
    {
        return $this->text($key) !== $key;
    }

    public function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, string|int> $parameters */
    public function url(string $tab, array $parameters = []): string
    {
        return $this->e($this->moduleLink . '&' . http_build_query(['tab' => $tab] + $parameters));
    }

    /** Hidden fields every form of the module posts: the action and the admin CSRF token. */
    public function action(string $action): string
    {
        return '<input type="hidden" name="token" value="' . $this->e($this->csrfToken) . '">'
            . '<input type="hidden" name="action" value="' . $this->e($action) . '">';
    }

    public function status(Status|string $status): string
    {
        $value = $status instanceof Status ? $status->value : $status;

        return '<span class="label ' . (self::STATUS_CLASSES[$value] ?? 'label-default') . '">' . $this->t('status.' . $value) . '</span>';
    }
}
