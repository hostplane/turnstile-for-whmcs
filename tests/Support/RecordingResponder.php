<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Http\Responder;

/**
 * Ends a refused request with an exception the test can catch.
 */
final class RecordingResponder implements Responder
{
    public function refuse(Request $request, string $notice): never
    {
        throw new RefusedRequest('refused', $notice);
    }

    public function acknowledge(bool $verified, string $notice): never
    {
        throw new RefusedRequest($verified ? 'acknowledged' : 'refused', $notice);
    }

    public function throttle(Request $request, string $notice, int $retryAfter): never
    {
        throw new RefusedRequest('throttled', $notice);
    }
}
