<?php

namespace JDZ\Captcha\Exception;

/**
 * The package's exception, with helpers that render it in the error shapes the widget reads.
 */
class CaptchaException extends \Exception
{
    /**
     * Returns the error under both the current keys (`success`, `errorCode`, `errorMessage`)
     * and the legacy ones (`error`, `error_message`).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => false,
            'errorCode' => $this->getCode(),
            'errorMessage' => $this->getMessage(),
            'error' => $this->getCode(),
            'error_message' => $this->getMessage(),
        ];
    }

    /**
     * Returns toArray() encoded as JSON.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Returns toJson() base64-encoded, the envelope the widget reads.
     */
    public function toResponse(): string
    {
        return base64_encode($this->toJson());
    }
}
