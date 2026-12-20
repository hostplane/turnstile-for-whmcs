<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Verification;

enum Outcome: string
{
    /** Cloudflare confirmed the token for this site and form. */
    case Passed = 'passed';

    /** The request carried no token. */
    case Missing = 'missing';

    /** The token was rejected, or was issued for another host name or form. */
    case Failed = 'failed';

    /** Cloudflare gave no valid answer; the form's fail-open setting decides. */
    case Unavailable = 'unavailable';
}
