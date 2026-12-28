<?php

declare(strict_types=1);

namespace JDZ\Captcha;

/**
 * The session's CSRF token, a random hex string the widget sends back in its payload and
 * in the X-JdzCaptcha-Token header. Captcha::init() makes it and stores it under `<nameSpace>.csrf`.
 */
final class CaptchaToken
{
    /** The random bytes of a new token: twice as many hex characters. */
    private const int LENGTH = 20;

    /**
     * @param string|null $value the token already in the session, if any
     */
    public function __construct(private ?string $value = null) {}

    /**
     * Returns the token, or an empty string when there is none yet.
     */
    public function __toString(): string
    {
        return (string) $this->value;
    }

    /**
     * Returns the token, making one first (40 hex characters) when none is set.
     *
     * @throws \Random\RandomException When the system has no CSPRNG.
     */
    public function make(): string
    {
        if (!$this->value) {
            // random_bytes() throws only when the system has no CSPRNG: no weaker fallback
            $this->value = bin2hex(random_bytes(self::LENGTH));
        }

        return $this->value;
    }
}
