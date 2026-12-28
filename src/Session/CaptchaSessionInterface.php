<?php

declare(strict_types=1);

namespace JDZ\Captcha\Session;

/**
 * The session store the captcha keeps its state in, under flat string keys
 * (`<nameSpace>.csrf`, `<nameSpace>.attempts`, `<nameSpace>.<id>`).
 */
interface CaptchaSessionInterface
{
    /**
     * Returns the value stored under the key, or $default when there is none.
     */
    public function get(string $key, mixed $default = null): mixed;
    /**
     * Stores a value under the key.
     */
    public function set(string $key, mixed $value): void;
    /** Is a non-null value stored under the key ? (isset semantics) */
    public function has(string $key): bool;
    /**
     * Removes the key; no error when it is absent.
     */
    public function remove(string $key): void;
    /**
     * Returns every entry of the session (not only the captcha's), keyed by name.
     */
    public function all(): array;
}
