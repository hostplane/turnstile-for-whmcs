<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

final class HttpResponse
{
    /**
     * @param int    $status HTTP status, 0 when no response was received
     * @param string $error  transport error, "" when a response was received
     */
    public function __construct(
        public readonly int $status,
        public readonly string $body = '',
        public readonly string $error = '',
    ) {
    }

    /** @return array<string, mixed>|null decoded JSON object, null when the body is not one */
    public function json(): ?array
    {
        $decoded = json_decode($this->body, true);

        return is_array($decoded) ? $decoded : null;
    }
}
