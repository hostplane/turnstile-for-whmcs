<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Platform;

/**
 * The parts of WHMCS the module depends on, behind one interface so the logic can be tested
 * without a WHMCS installation.
 */
interface Platform
{
    /** System URL of the installation, without a trailing slash. */
    public function systemUrl(): string;

    /** Visitor address as WHMCS resolves it, trusted proxies included. */
    public function remoteIp(): string;

    public function sessionGet(string $key): mixed;

    public function sessionSet(string $key, mixed $value): void;

    /** Value of a cookie of the request, "" when it is not set. */
    public function cookie(string $name): string;

    /** Sets a cookie for the client area that scripts cannot read. */
    public function setCookie(string $name, string $value, int $expires): void;

    /** Id of the signed-in administrator, 0 when there is none. */
    public function adminId(): int;

    /** Id of the signed-in client, 0 when there is none. */
    public function clientId(): int;

    /** Value of a WHMCS general setting (tblconfiguration). */
    public function configValue(string $name): string;

    /** Name of the client area language of the current visitor, for example "english". */
    public function language(): string;

    /** Text of a WHMCS language key, or null when the language defines none. */
    public function translate(string $key): ?string;

    public function logActivity(string $message): void;

    public function encrypt(string $value): string;

    public function decrypt(string $value): string;

    public function time(): int;
}
