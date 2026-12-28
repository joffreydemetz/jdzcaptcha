<?php

namespace JDZ\Captcha;

/**
 * The session's CSRF token, a random hex string the widget sends back in its payload and
 * in the X-JdzCaptcha-Token header. Captcha::init() makes it and stores it under `<nameSpace>.csrf`.
 */
class CaptchaToken
{
    /** @deprecated since 2.3.0, private in 3.0.0 */
    public int $length = 20;
    /** @deprecated since 2.3.0, private in 3.0.0 */
    public bool $active = false;
    /** @deprecated since 2.3.0, private in 3.0.0: read the token with make() or (string) $token */
    public ?string $value = null;

    /**
     * @param bool        $active whether the check is on (the `token` config key)
     * @param string|null $value  the token already in the session, if any
     */
    public function __construct(bool $active, ?string $value)
    {
        $this->active = $active;
        $this->value = $value;
    }

    /**
     * Returns the token, or an empty string when there is none yet.
     */
    public function __toString(): string
    {
        return (string) $this->value;
    }

    /**
     * Returns the token, making one first (2 x $length hex characters) when none is set.
     *
     * @throws \Random\RandomException When the system has no CSPRNG.
     */
    public function make(): string
    {
        if (!$this->value) {
            // random_bytes() throws only when the system has no CSPRNG: no weaker fallback
            $this->value = bin2hex(random_bytes($this->length));
        }

        return $this->value;
    }

    /**
     * @deprecated since 2.3.0, removed in 3.0.0: Captcha::validateToken() is the check the package uses
     */
    public function validate(?string $payloadToken, ?string $headerToken = null): bool
    {
        if (false === $this->active) {
            return true;
        }

        // If the token is empty but the option is enabled, the token was never requested.
        if (empty($this->value)) {
            return false;
        }

        // Validate the payload and header token (if set) against the session token.
        if (null !== $headerToken && !hash_equals($this->value, $headerToken)) {
            return false;
        }

        return null !== $payloadToken && hash_equals($this->value, $payloadToken);
    }
}
