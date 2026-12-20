<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Cloudflare;

/**
 * A Turnstile widget of a Cloudflare account.
 */
final class Widget
{
    public const MODES = ['managed', 'non-interactive', 'invisible'];

    /**
     * @param string       $secret  secret key; Cloudflare returns it for a single widget, not in listings
     * @param list<string> $domains host names the widget issues tokens for
     */
    public function __construct(
        public readonly string $siteKey,
        public readonly string $secret,
        public readonly string $name,
        public readonly array $domains,
        public readonly string $mode,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['sitekey'] ?? ''),
            (string) ($data['secret'] ?? ''),
            (string) ($data['name'] ?? ''),
            array_values(array_map('strval', (array) ($data['domains'] ?? []))),
            (string) ($data['mode'] ?? ''),
        );
    }

    /** Whether the widget issues tokens for the host name: it lists the name itself or a parent domain. */
    public function covers(string $hostname): bool
    {
        $hostname = strtolower($hostname);
        foreach ($this->domains as $domain) {
            $domain = strtolower($domain);
            if ($hostname === $domain || str_ends_with($hostname, '.' . $domain)) {
                return true;
            }
        }

        return false;
    }
}
