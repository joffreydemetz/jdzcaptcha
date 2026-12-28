<?php

declare(strict_types=1);

namespace JDZ\Captcha;

/**
 * The JSON body of the answer action (a=2): `success`, `errorCode`, `errorMessage`.
 */
final readonly class CaptchaResponse implements \JsonSerializable
{
    public bool $success;
    public int $errorCode;
    public string $errorMessage;

    /**
     * An error code above 0 with a message makes a failure whatever $success says;
     * a success carries no error.
     */
    public function __construct(bool $success = false, int $errorCode = 0, string $errorMessage = '')
    {
        if ($errorCode > 0 && '' !== $errorMessage) {
            $success = false;
        }

        if (true === $success) {
            $errorCode = 0;
            $errorMessage = '';
        }

        $this->success = $success;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
    }

    /**
     * Returns the response as an array.
     *
     * @return array{success: bool, errorCode: int, errorMessage: string}
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'errorCode' => $this->errorCode,
            'errorMessage' => $this->errorMessage,
        ];
    }

    /**
     * Returns toArray(), for json_encode().
     *
     * @return array{success: bool, errorCode: int, errorMessage: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
