<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Admin;

use Hostplane\TurnstileForWhmcs\Cloudflare\Api;
use Hostplane\TurnstileForWhmcs\Cloudflare\ApiException;
use Hostplane\TurnstileForWhmcs\Cloudflare\Widget;
use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Container;
use Hostplane\TurnstileForWhmcs\Form\FormRegistry;
use Hostplane\TurnstileForWhmcs\Module;
use Hostplane\TurnstileForWhmcs\Security\ClientAddress;

/**
 * The module's page in the admin area (Addons > Turnstile for WHMCS).
 */
final class Controller
{
    private const TABS = ['overview', 'settings', 'forms', 'cloudflare', 'diagnostics', 'log'];
    private const PERIODS = [1, 7, 30];
    private const LOG_PAGE_SIZE = 50;
    private const FLASH_KEY = 'TurnstileForWhmcsFlash';

    private readonly Settings $settings;
    private readonly View $view;
    private readonly string $moduleLink;

    /** @var \Closure(string): void */
    private readonly \Closure $redirector;

    /** @var list<array{type: string, message: string}> */
    private array $messages = [];

    /**
     * @param array<string, mixed>         $vars       variables WHMCS passes to the module's output function
     * @param (\Closure(string): void)|null $redirector sends the browser to an address; by default with a
     *                                                 Location header that ends the request
     */
    public function __construct(private readonly Container $container, array $vars, ?\Closure $redirector = null)
    {
        $this->redirector = $redirector ?? static function (string $address): void {
            header('Location: ' . $address);
            exit;
        };
        $this->settings = $container->settings();
        $this->moduleLink = (string) ($vars['modulelink'] ?? 'addonmodules.php?module=' . Module::NAME);
        $this->view = new View(
            Module::path('views'),
            $this->moduleLink,
            $container->translator(),
            array_map('strval', (array) ($vars['_lang'] ?? [])),
            function_exists('generate_token') ? (string) generate_token('plain') : '',
        );
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     */
    public function handle(array $query, array $post, array $server): string
    {
        $tab = in_array($query['tab'] ?? '', self::TABS, true) ? (string) $query['tab'] : self::TABS[0];

        if (strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET')) === 'POST' && isset($post['action'])) {
            // WHMCS ends the request itself when the token is wrong; the result is checked all the same.
            if (!function_exists('check_token') || check_token('WHMCS.admin.default')) {
                $this->dispatch((string) $post['action'], $post);
            }
            if ($this->redirect($tab)) {
                return '';
            }
        }
        $this->messages = array_merge($this->takeFlash(), $this->messages);

        return $this->view->render('layout', [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'messages' => $this->messages,
            'content' => $this->view->render($tab, $this->data($tab, $query, $server)),
        ]);
    }

    /** @param array<string, mixed> $post */
    private function dispatch(string $action, array $post): void
    {
        try {
            match ($action) {
                'save_settings' => $this->saveSettings($post),
                'save_forms' => $this->saveForms($post),
                'add_custom_form' => $this->addCustomForm($post),
                'delete_custom_form' => $this->deleteCustomForm((string) ($post['id'] ?? '')),
                'clear_log' => $this->clearLog(),
                'cloudflare_connect' => $this->cloudflareConnect($post),
                'cloudflare_disconnect' => $this->cloudflareDisconnect(),
                'cloudflare_use_widget' => $this->cloudflareUseWidget((string) ($post['site_key'] ?? '')),
                'cloudflare_create_widget' => $this->cloudflareCreateWidget($post),
                'cloudflare_add_hostname' => $this->cloudflareAddHostname((string) ($post['site_key'] ?? '')),
                'cloudflare_set_mode' => $this->cloudflareSetMode((string) ($post['site_key'] ?? ''), (string) ($post['mode'] ?? '')),
                'cloudflare_rotate_secret' => $this->cloudflareRotateSecret(),
                default => $this->flash('error', $this->view->text('flash.unknown_action')),
            };
        } catch (ApiException $exception) {
            $this->flash('error', $this->view->text('flash.cloudflare_error', $exception->getMessage()));
        }
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $server
     * @return array<string, mixed>
     */
    private function data(string $tab, array $query, array $server): array
    {
        $registry = $this->container->registry();
        $connectionAddress = (string) ($server['REMOTE_ADDR'] ?? '');

        switch ($tab) {
            case 'settings':
                return ['settings' => $this->settings, 'sections' => SettingsLayout::SECTIONS, 'forms' => $registry->all()];
            case 'forms':
                return [
                    'settings' => $this->settings,
                    'builtIn' => FormRegistry::builtIn(),
                    'forms' => $registry->all(),
                    'overrides' => $this->settings->json('selector_overrides'),
                    'totals' => $this->totals(7),
                ];
            case 'cloudflare':
                return $this->cloudflareData();
            case 'diagnostics':
                return ['checks' => $this->container->inspector()->inspect($connectionAddress)];
            case 'log':
                $page = max(1, (int) ($query['page'] ?? 1));
                $events = $this->container->events();

                return [
                    'events' => $events->events(self::LOG_PAGE_SIZE, ($page - 1) * self::LOG_PAGE_SIZE),
                    'page' => $page,
                    'pages' => max(1, (int) ceil($events->eventCount() / self::LOG_PAGE_SIZE)),
                    'enabled' => $this->settings->bool('log_events'),
                ];
            default:
                $days = in_array((int) ($query['days'] ?? 7), self::PERIODS, true) ? (int) ($query['days'] ?? 7) : 7;

                return [
                    'settings' => $this->settings,
                    'version' => Module::VERSION,
                    'days' => $days,
                    'periods' => self::PERIODS,
                    'totals' => $this->totals($days),
                    'forms' => $registry->all(),
                    'protected' => array_keys($registry->protected()),
                    'checks' => array_values(array_filter(
                        $this->container->inspector()->inspect($connectionAddress, false),
                        static fn ($check): bool => in_array($check->status->value, ['error', 'warning'], true),
                    )),
                ];
        }
    }

    /** @return array<string, array<string, int>> */
    private function totals(int $days): array
    {
        $since = $this->container->platform()->time() - ($days - 1) * 86400;

        return $this->container->events()->totals(gmdate('Y-m-d', $since));
    }

    /** @param array<string, mixed> $post */
    private function saveSettings(array $post): void
    {
        $input = [];
        foreach (SettingsLayout::controls() as $key => $control) {
            $value = $post[$key] ?? null;
            if ($control === SettingsLayout::TOGGLE) {
                $input[$key] = $value !== null;
            } elseif ($control === SettingsLayout::FORMS) {
                $input[$key] = array_values(array_intersect(array_map('strval', (array) $value), array_keys($this->container->registry()->all())));
            } elseif ($control === SettingsLayout::PASSWORD) {
                // An empty secret field keeps the stored value.
                if (is_string($value) && trim($value) !== '') {
                    $input[$key] = $value;
                }
            } elseif ($value !== null) {
                $input[$key] = $value;
            }
        }
        if (isset($input['hostnames'])) {
            $input['hostnames'] = array_map([self::class, 'hostname'], preg_split('/[\s,]+/', (string) $input['hostnames']) ?: []);
        }
        if (isset($input['ip_allowlist'])) {
            $ranges = array_filter(preg_split('/[\s,]+/', (string) $input['ip_allowlist']) ?: []);
            $valid = array_filter($ranges, [ClientAddress::class, 'isValidRange']);
            if (count($valid) !== count($ranges)) {
                $this->flash('warning', $this->view->text('flash.invalid_ranges', implode(', ', array_diff($ranges, $valid))));
            }
            $input['ip_allowlist'] = array_values($valid);
        }
        $this->settings->update($input);
        $this->flash('success', $this->view->text('flash.settings_saved'));
    }

    /** @param array<string, mixed> $post */
    private function saveForms(array $post): void
    {
        $builtIn = array_keys(FormRegistry::builtIn());
        $overrides = [];
        foreach ((array) ($post['selector'] ?? []) as $id => $selector) {
            if (in_array($id, $builtIn, true) && trim((string) $selector) !== '') {
                $overrides[$id] = trim((string) $selector);
            }
        }
        $this->settings->update([
            'forms' => array_values(array_intersect(array_map('strval', (array) ($post['forms'] ?? [])), $builtIn)),
            'selector_overrides' => $overrides,
        ]);
        $this->flash('success', $this->view->text('flash.forms_saved'));
    }

    /** @param array<string, mixed> $post */
    private function addCustomForm(array $post): void
    {
        $form = FormRegistry::customForm([
            'id' => (string) ($post['id'] ?? ''),
            'selector' => (string) ($post['selector'] ?? ''),
            'path' => (string) ($post['path'] ?? ''),
        ]);
        if ($form === null) {
            $this->flash('error', $this->view->text('flash.custom_form_invalid'));

            return;
        }
        if ($this->container->registry()->get($form->id) !== null) {
            $this->flash('error', $this->view->text('flash.custom_form_exists', $form->id));

            return;
        }
        $custom = $this->settings->json('custom_forms');
        $custom[] = ['id' => $form->id, 'selector' => $form->selectors[0], 'path' => $form->path];
        $this->settings->update(['custom_forms' => array_values($custom)]);
        $this->flash('success', $this->view->text('flash.custom_form_added', $form->id));
    }

    private function deleteCustomForm(string $id): void
    {
        $custom = array_filter(
            $this->settings->json('custom_forms'),
            static fn ($form): bool => FormRegistry::slug((string) ($form['id'] ?? '')) !== $id,
        );
        $this->settings->update(['custom_forms' => array_values($custom)]);
        $this->flash('success', $this->view->text('flash.custom_form_deleted', $id));
    }

    private function clearLog(): void
    {
        $this->container->events()->clear();
        $this->flash('success', $this->view->text('flash.log_cleared'));
    }

    /** @return array<string, mixed> */
    private function cloudflareData(): array
    {
        $api = $this->container->cloudflare();
        $data = [
            'connected' => $api !== null,
            'accountId' => $this->settings->string('cf_account_id'),
            'siteKey' => $this->settings->string('site_key'),
            'hostname' => $this->systemHostname(),
            'modes' => Widget::MODES,
            'widgets' => [],
            'error' => '',
        ];
        if ($api !== null) {
            try {
                $data['widgets'] = $api->listWidgets();
            } catch (ApiException $exception) {
                $data['error'] = $exception->getMessage();
            }
        }

        return $data;
    }

    /** @param array<string, mixed> $post */
    private function cloudflareConnect(array $post): void
    {
        $accountId = strtolower(trim((string) ($post['cf_account_id'] ?? '')));
        $token = trim((string) ($post['cf_api_token'] ?? ''));
        if (!Api::isValidAccountId($accountId) || $token === '') {
            $this->flash('error', $this->view->text('flash.cloudflare_credentials_invalid'));

            return;
        }
        // The credentials are stored only once Cloudflare has accepted them.
        $widgets = (new Api($this->container->http(), $accountId, $token))->listWidgets();
        $this->settings->update(['cf_account_id' => $accountId, 'cf_api_token' => $token]);
        $this->flash('success', $this->view->text('flash.cloudflare_connected', count($widgets)));
    }

    private function cloudflareDisconnect(): void
    {
        $this->settings->update(['cf_account_id' => '', 'cf_api_token' => '']);
        $this->flash('success', $this->view->text('flash.cloudflare_disconnected'));
    }

    private function cloudflareUseWidget(string $siteKey): void
    {
        $this->adoptWidget($this->api()->getWidget($siteKey));
    }

    /** @param array<string, mixed> $post */
    private function cloudflareCreateWidget(array $post): void
    {
        $name = trim((string) ($post['name'] ?? '')) ?: $this->systemHostname();
        $mode = in_array($post['mode'] ?? '', Widget::MODES, true) ? (string) $post['mode'] : Widget::MODES[0];
        $domains = array_values(array_unique([$this->systemHostname(), ...$this->settings->list('hostnames')]));
        $this->adoptWidget($this->api()->createWidget($name, $domains, $mode));
    }

    private function cloudflareAddHostname(string $siteKey): void
    {
        $api = $this->api();
        $widget = $api->getWidget($siteKey);
        $domains = array_values(array_unique([...$widget->domains, $this->systemHostname()]));
        $api->updateWidget($widget->siteKey, $widget->name, $domains, $widget->mode);
        $this->flash('success', $this->view->text('flash.cloudflare_hostname_added', $this->systemHostname(), $widget->name));
    }

    private function cloudflareSetMode(string $siteKey, string $mode): void
    {
        if (!in_array($mode, Widget::MODES, true)) {
            return;
        }
        $api = $this->api();
        $widget = $api->getWidget($siteKey);
        $api->updateWidget($widget->siteKey, $widget->name, $widget->domains, $mode);
        $this->flash('success', $this->view->text('flash.cloudflare_mode_set', $widget->name, $mode));
    }

    private function cloudflareRotateSecret(): void
    {
        $widget = $this->api()->rotateSecret($this->settings->string('site_key'));
        if ($widget->secret === '') {
            throw new ApiException('Cloudflare returned no secret key');
        }
        $this->settings->update(['secret_key' => $widget->secret]);
        $this->flash('success', $this->view->text('flash.cloudflare_secret_rotated'));
    }

    /** Takes the keys of a widget into the settings. */
    private function adoptWidget(Widget $widget): void
    {
        if ($widget->siteKey === '' || $widget->secret === '') {
            throw new ApiException('Cloudflare returned no keys for the widget');
        }
        $this->settings->update(['site_key' => $widget->siteKey, 'secret_key' => $widget->secret]);
        $this->flash('success', $this->view->text('flash.cloudflare_widget_adopted', $widget->name));
        if (!$widget->covers($this->systemHostname())) {
            $this->flash('warning', $this->view->text('flash.cloudflare_hostname_missing', $this->systemHostname()));
        }
    }

    private function api(): Api
    {
        return $this->container->cloudflare() ?? throw new ApiException('No Cloudflare account is connected');
    }

    private function systemHostname(): string
    {
        return strtolower((string) parse_url($this->container->platform()->systemUrl(), PHP_URL_HOST));
    }

    /** Host name of an entry that may have been pasted as an address. */
    private static function hostname(string $value): string
    {
        $value = strtolower(trim($value));

        return (string) (parse_url(str_contains($value, '://') ? $value : 'https://' . $value, PHP_URL_HOST) ?: '');
    }

    private function flash(string $type, string $message): void
    {
        $this->messages[] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    private function takeFlash(): array
    {
        $platform = $this->container->platform();
        $stored = $platform->sessionGet(self::FLASH_KEY);
        $platform->sessionSet(self::FLASH_KEY, '');
        $messages = is_string($stored) ? json_decode($stored, true) : null;

        return is_array($messages) ? $messages : [];
    }

    /**
     * Returns to the page with GET after an action, so reloading it does not repeat the action.
     * When output has already started the page is rendered in place instead.
     *
     * @return bool whether the redirect was sent
     */
    private function redirect(string $tab): bool
    {
        if (headers_sent()) {
            return false;
        }
        $this->container->platform()->sessionSet(self::FLASH_KEY, (string) json_encode($this->messages));
        ($this->redirector)($this->moduleLink . '&tab=' . $tab);

        return true;
    }
}
