<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Cloudflare;

use Hostplane\TurnstileForWhmcs\Http\HttpClient;

/**
 * Turnstile widget management of the Cloudflare API. The API token needs the account permission
 * "Turnstile: Edit".
 *
 * @see https://developers.cloudflare.com/turnstile/get-started/widget-management/api/
 */
final class Api
{
    private const BASE_URL = 'https://api.cloudflare.com/client/v4';
    private const TIMEOUT = 15;
    private const PAGE_SIZE = 50;
    private const MAX_PAGES = 20;

    public function __construct(
        private readonly HttpClient $http,
        private readonly string $accountId,
        private readonly string $token,
    ) {
    }

    public static function isValidAccountId(string $accountId): bool
    {
        return preg_match('/^[a-f0-9]{32}$/', $accountId) === 1;
    }

    /** @return list<Widget> widgets of the account, without their secret keys */
    public function listWidgets(): array
    {
        $widgets = [];
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $response = $this->call('GET', '?page=' . $page . '&per_page=' . self::PAGE_SIZE);
            foreach ((array) ($response['result'] ?? []) as $item) {
                $widgets[] = Widget::fromArray((array) $item);
            }
            $totalPages = (int) ($response['result_info']['total_pages'] ?? 1);
            if ($page >= $totalPages) {
                break;
            }
        }

        return $widgets;
    }

    public function getWidget(string $siteKey): Widget
    {
        return $this->widget($this->call('GET', '/' . rawurlencode($siteKey)));
    }

    /** @param list<string> $domains */
    public function createWidget(string $name, array $domains, string $mode): Widget
    {
        return $this->widget($this->call('POST', '', ['name' => $name, 'domains' => $domains, 'mode' => $mode]));
    }

    /**
     * Cloudflare replaces the widget's name, domains and mode together, so all three are sent.
     *
     * @param list<string> $domains
     */
    public function updateWidget(string $siteKey, string $name, array $domains, string $mode): Widget
    {
        return $this->widget($this->call(
            'PUT',
            '/' . rawurlencode($siteKey),
            ['name' => $name, 'domains' => $domains, 'mode' => $mode],
        ));
    }

    /**
     * Issues a new secret key. Unless it is invalidated immediately, Cloudflare accepts the
     * previous key for two more hours.
     */
    public function rotateSecret(string $siteKey, bool $invalidateImmediately = false): Widget
    {
        return $this->widget($this->call(
            'POST',
            '/' . rawurlencode($siteKey) . '/rotate_secret',
            ['invalidate_immediately' => $invalidateImmediately],
        ));
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, ?array $payload = null): array
    {
        $response = $this->http->request(
            $method,
            self::BASE_URL . '/accounts/' . rawurlencode($this->accountId) . '/challenges/widgets' . $path,
            ['Authorization' => 'Bearer ' . $this->token, 'Content-Type' => 'application/json'],
            $payload === null ? null : (string) json_encode($payload),
            self::TIMEOUT,
        );
        $data = $response->json();
        if ($data === null) {
            throw new ApiException($response->error !== '' ? $response->error : 'Unexpected answer from Cloudflare (HTTP ' . $response->status . ')');
        }
        if (($data['success'] ?? false) !== true) {
            $messages = [];
            foreach ((array) ($data['errors'] ?? []) as $error) {
                $messages[] = trim((string) ($error['message'] ?? '') . ' (' . (string) ($error['code'] ?? '') . ')');
            }

            throw new ApiException($messages !== [] ? implode('; ', $messages) : 'Cloudflare refused the request (HTTP ' . $response->status . ')');
        }

        return $data;
    }

    /** @param array<string, mixed> $response */
    private function widget(array $response): Widget
    {
        return Widget::fromArray((array) ($response['result'] ?? []));
    }
}
