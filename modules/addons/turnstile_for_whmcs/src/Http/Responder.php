<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

/**
 * Answers a refused request and ends it.
 */
interface Responder
{
    /** Answers a form submission without a valid token. */
    public function refuse(Request $request, string $notice): never;

    /** Answers the page script's call that verifies a background form for the session. */
    public function acknowledge(bool $verified, string $notice): never;

    /** Answers a domain lookup over the limit. */
    public function throttle(Request $request, string $notice, int $retryAfter): never;
}
