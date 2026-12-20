<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Log;

use Hostplane\TurnstileForWhmcs\Config\Settings;
use Hostplane\TurnstileForWhmcs\Http\Request;
use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\RateLimit\FixedWindowLimiter;
use Hostplane\TurnstileForWhmcs\Verification\Outcome;
use Hostplane\TurnstileForWhmcs\Verification\Result;

/**
 * Records what the guard decided: a daily counter per form and outcome for the statistics, and an
 * event for every check that did not pass. Events are capped per hour, so a flood of rejected
 * requests cannot fill the table; the counters keep counting.
 */
final class EventLog
{
    /** Outcome of a domain lookup refused over the lookup limit. */
    public const THROTTLED = 'throttled';

    public function __construct(
        private readonly Settings $settings,
        private readonly Platform $platform,
        private readonly EventStore $store,
        private readonly FixedWindowLimiter $limiter,
    ) {
    }

    public function recordVerification(string $form, Result $result, bool $allowed, Request $request): void
    {
        $this->record($form, $result->outcome->value, $result->reason, $allowed, $request, $result->outcome !== Outcome::Passed);
    }

    public function recordThrottled(string $form, Request $request): void
    {
        $this->record($form, self::THROTTLED, 'domain lookup limit reached', false, $request, true);
    }

    /** Deletes records older than the retention period; run by the daily cron hook. */
    public function prune(): void
    {
        $before = $this->platform->time() - $this->settings->int('log_retention_days') * 86400;
        $this->store->prune(gmdate('Y-m-d H:i:s', $before));
    }

    private function record(string $form, string $outcome, string $reason, bool $allowed, Request $request, bool $asEvent): void
    {
        if (!$this->settings->bool('log_events')) {
            return;
        }
        try {
            $now = $this->platform->time();
            $this->store->count(gmdate('Y-m-d', $now), $form, $outcome);
            if (!$asEvent || !$this->underHourlyCap()) {
                return;
            }
            $this->store->add([
                'created_at' => gmdate('Y-m-d H:i:s', $now),
                'form' => $form,
                'outcome' => $outcome,
                'reason' => $reason,
                'allowed' => $allowed,
                'ip' => $this->settings->bool('log_store_ip') ? $this->platform->remoteIp() : '',
                'path' => $request->path(),
            ]);
            if ($this->settings->bool('log_activity')) {
                $this->platform->logActivity(sprintf(
                    'Turnstile: %s form %s (%s), request %s',
                    $form,
                    $outcome,
                    $reason,
                    $allowed ? 'let through' : 'refused',
                ));
            }
        } catch (\Throwable) {
            // Logging must never decide the fate of a request.
        }
    }

    private function underHourlyCap(): bool
    {
        $cap = $this->settings->int('log_hourly_cap');

        return $cap === 0 || $this->limiter->hit('event-log', 3600) <= $cap;
    }
}
