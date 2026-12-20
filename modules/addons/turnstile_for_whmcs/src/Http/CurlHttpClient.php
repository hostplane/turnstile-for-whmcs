<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

use Hostplane\TurnstileForWhmcs\Module;

final class CurlHttpClient implements HttpClient
{
    private const CONNECT_TIMEOUT = 3;

    public function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 5): HttpResponse
    {
        $handle = curl_init($url);
        if ($handle === false) {
            return new HttpResponse(0, '', 'cURL could not be initialised');
        }
        $lines = ['User-Agent: ' . str_replace(' ', '', Module::TITLE) . '/' . Module::VERSION];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(self::CONNECT_TIMEOUT, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle) !== 0 ? curl_error($handle) : '';
        curl_close($handle);

        return new HttpResponse($status, is_string($response) ? $response : '', $error);
    }
}
