<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Http;

use Hostplane\TurnstileForWhmcs\Platform\Platform;

/**
 * A script that sent the request receives JSON; a visitor who submitted a form is sent back to it,
 * where the widget script shows the notice.
 */
final class ClientAreaResponder implements Responder
{
    /** Query flag that makes the widget script show the notice on the form. */
    public const FAILED_FLAG = 'turnstile';
    public const FAILED_VALUE = 'failed';

    public function __construct(private readonly Platform $platform)
    {
    }

    public function refuse(Request $request, string $notice): never
    {
        if ($request->isBackground()) {
            $this->json(403, $notice);
        }
        header('Location: ' . $this->formAddress($request), true, 303);
        exit;
    }

    public function acknowledge(bool $verified, string $notice): never
    {
        if (!$verified) {
            $this->json(403, $notice);
        }
        header('Content-Type: application/json');
        echo json_encode(['result' => 'success']);
        exit;
    }

    public function throttle(Request $request, string $notice, int $retryAfter): never
    {
        header('Retry-After: ' . max(1, $retryAfter));
        if ($request->isBackground()) {
            $this->json(429, $notice);
        }
        http_response_code(429);
        header('Content-Type: text/plain; charset=utf-8');
        echo $notice;
        exit;
    }

    /** Address of the form the request came from: the referring page when it belongs to this installation. */
    public function formAddress(Request $request): string
    {
        $system = $this->platform->systemUrl();
        $back = $request->referer();
        if ($back === '' || !str_starts_with($back, $system . '/')) {
            $back = $system . '/';
        }
        $flag = self::FAILED_FLAG . '=' . self::FAILED_VALUE;
        $back = (string) preg_replace('/([?&])' . preg_quote($flag, '/') . '(&|$)/', '$1', $back);
        $back = rtrim($back, '?&');

        return $back . (str_contains($back, '?') ? '&' : '?') . $flag;
    }

    private function json(int $status, string $notice): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['result' => 'error', 'error' => $notice]);
        exit;
    }
}
