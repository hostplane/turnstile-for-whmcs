<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

interface HttpClient
{
    /**
     * @param array<string, string> $headers
     * @param string|null           $body    request body, already encoded
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 5): HttpResponse;
}
