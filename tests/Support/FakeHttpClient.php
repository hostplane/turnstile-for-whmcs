<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Http\HttpClient;
use Hostplane\TurnstileForWhmcs\Http\HttpResponse;

/**
 * Answers requests from a queue and records them.
 */
final class FakeHttpClient implements HttpClient
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    /** @var list<HttpResponse> */
    private array $responses = [];

    /** @param array<string, mixed> $payload */
    public function queueJson(array $payload, int $status = 200): self
    {
        $this->responses[] = new HttpResponse($status, (string) json_encode($payload));

        return $this;
    }

    public function queue(HttpResponse $response): self
    {
        $this->responses[] = $response;

        return $this;
    }

    public function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 5): HttpResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        return array_shift($this->responses) ?? new HttpResponse(0, '', 'no response queued');
    }

    /** @return array<string, string> form fields of the last request */
    public function lastForm(): array
    {
        parse_str((string) ($this->requests[array_key_last($this->requests)]['body'] ?? ''), $fields);

        return array_map('strval', $fields);
    }
}
