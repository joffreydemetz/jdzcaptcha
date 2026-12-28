<?php

namespace JDZ\Captcha\Session;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Session adapter over a Symfony HttpFoundation session; the captcha keys are session attributes.
 */
class SymfonySession implements CaptchaSessionInterface
{
    private SessionInterface $session;

    /**
     * Wraps the request's Symfony session.
     */
    public function __construct(SessionInterface $session)
    {
        $this->session = $session;
    }

    /**
     * Returns the session attribute, or $default when it is absent.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->session->get($key, $default);
    }

    /**
     * Sets the session attribute.
     */
    public function set(string $key, mixed $value): void
    {
        $this->session->set($key, $value);
    }

    /**
     * Same meaning as the other adapters (isset): a stored null is absent.
     * Symfony's own has() is array_key_exists().
     */
    public function has(string $key): bool
    {
        return null !== $this->session->get($key);
    }

    /**
     * Removes the session attribute.
     */
    public function remove(string $key): void
    {
        $this->session->remove($key);
    }

    /**
     * Returns every session attribute.
     */
    public function all(): array
    {
        return $this->session->all();
    }
}
