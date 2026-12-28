<?php

declare(strict_types=1);

namespace JDZ\Captcha\Session;

/**
 * Session adapter for PSR-7/PSR-15 frameworks (Slim, Mezzio, etc.).
 *
 * Does NOT auto-start the session — the consuming app must ensure
 * the session is started via middleware before using this adapter.
 */
class PsrSession implements CaptchaSessionInterface
{
    /**
     * Returns $_SESSION[$key], or $default when it is unset or null.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Sets $_SESSION[$key].
     */
    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Tells whether $_SESSION[$key] is set and not null.
     */
    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Unsets $_SESSION[$key].
     */
    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Returns the whole $_SESSION array; the session must be started.
     */
    public function all(): array
    {
        return $_SESSION ?? [];
    }
}
