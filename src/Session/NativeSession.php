<?php

declare(strict_types=1);

namespace JDZ\Captcha\Session;

/**
 * Session adapter over $_SESSION that starts the PHP session itself when none is active.
 */
class NativeSession implements CaptchaSessionInterface
{
    /**
     * Starts the PHP session when none is active (before any output is sent).
     */
    public function __construct()
    {
        if (session_status() === \PHP_SESSION_NONE) {
            session_start();
        }
    }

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
     * Returns the whole $_SESSION array.
     */
    public function all(): array
    {
        return $_SESSION ?? [];
    }
}
