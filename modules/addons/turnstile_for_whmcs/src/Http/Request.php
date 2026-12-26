<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

use Hostplane\TurnstileForWhmcs\Module;

/**
 * The current request as the form matcher and the guard read it.
 *
 * WHMCS reads form fields from the query string and the request body alike, so a field is looked
 * up in every source a request can carry it in.
 */
final class Request
{
    /** Cloudflare issues tokens of at most 2048 characters. */
    private const TOKEN_MAX_LENGTH = 2048;

    /** Bodies without data. Scripts that have nothing to send post one of the JSON values. */
    private const EMPTY_BODIES = ['', 'null', '{}', '[]'];

    /** Field of the call the page script makes to verify a background form for the session. */
    public const SESSION_VERIFICATION_FIELD = 'turnstile_for_whmcs_verify';

    /**
     * @param array<string, mixed> $server
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $merged the merged request variables ($_REQUEST)
     * @param string $input stream of the raw request body
     */
    public function __construct(
        private readonly array $server,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $merged = [],
        private readonly string $input = 'php://input',
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_SERVER, $_GET, $_POST, $_REQUEST);
    }

    public function method(): string
    {
        return strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    /** Whether the request only reads: GET or HEAD. */
    public function isRead(): bool
    {
        return in_array($this->method(), ['GET', 'HEAD'], true);
    }

    public function uri(): string
    {
        return (string) ($this->server['REQUEST_URI'] ?? '');
    }

    /** Decoded, normalised path of the request. */
    public function path(): string
    {
        // Not parse_url(): it takes "//login" for a host name and gives up on addresses such as "///login".
        $path = preg_replace('#^[a-z][a-z0-9+.-]*://[^/?\#]*#i', '', $this->uri());

        return self::normalizePath(rawurldecode((string) preg_replace('/[?#].*$/s', '', (string) $path)));
    }

    public function queryString(): string
    {
        return explode('?', $this->uri(), 2)[1] ?? '';
    }

    public function scriptName(): string
    {
        return self::normalizePath((string) ($this->server['SCRIPT_NAME'] ?? ''));
    }

    /**
     * One spelling for the paths a server and WHMCS take for the same page: a leading slash, no
     * trailing or repeated slashes and no "." or ".." segments. The root is "".
     */
    public static function normalizePath(string $path): string
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return $segments === [] ? '' : '/' . implode('/', $segments);
    }

    public function script(): string
    {
        return basename($this->scriptName());
    }

    /**
     * Values sent for a parameter, one per source that carries it.
     *
     * @return list<string>
     */
    public function values(string $name): array
    {
        $values = [];
        foreach ([$this->query, $this->body, $this->merged] as $source) {
            if (isset($source[$name])) {
                $values[] = is_scalar($source[$name]) ? (string) $source[$name] : '';
            }
        }

        return $values;
    }

    public function has(string $name): bool
    {
        return $this->values($name) !== [];
    }

    public function hasValue(string $name, string $value): bool
    {
        return in_array($value, $this->values($name), true);
    }

    /** Whether the request carries data besides its route, in the query string or in a body of any type. */
    public function carriesData(): bool
    {
        // Not $_GET: WHMCS adds the language of the visitor to it.
        parse_str($this->queryString(), $query);
        unset($query['rp']);

        return $query !== []
            || $this->body !== []
            || !in_array(trim((string) file_get_contents($this->input)), self::EMPTY_BODIES, true);
    }

    /** Widget token of the request, "" when there is none or it is longer than a token can be. */
    public function token(): string
    {
        foreach ([$this->body, $this->query] as $source) {
            $token = $source[Module::TOKEN_FIELD] ?? null;
            if (is_string($token) && $token !== '') {
                return strlen($token) <= self::TOKEN_MAX_LENGTH ? $token : '';
            }
        }

        return '';
    }

    /** Whether a script sent the request and expects data instead of a page. */
    public function isBackground(): bool
    {
        if (strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
            return true;
        }
        // Requests made with fetch() carry no such header; browsers mark them as not being a navigation.
        if (strtolower((string) ($this->server['HTTP_SEC_FETCH_DEST'] ?? '')) === 'empty') {
            return true;
        }
        $accept = strtolower((string) ($this->server['HTTP_ACCEPT'] ?? ''));

        return str_contains($accept, 'application/json') && !str_contains($accept, 'text/html');
    }

    /** Address of the referring page. WHMCS escapes the server variables, so entities are decoded. */
    public function referer(): string
    {
        return html_entity_decode((string) ($this->server['HTTP_REFERER'] ?? ''), ENT_QUOTES | ENT_HTML5);
    }

    /**
     * Form the page script asks to verify for the session, "" when the request is not such a call.
     * The script sends it with the token of a background form as soon as the widget is solved.
     */
    public function sessionVerification(): string
    {
        $form = $this->body[self::SESSION_VERIFICATION_FIELD] ?? null;

        return !$this->isRead() && is_string($form) ? $form : '';
    }
}
