<?php

declare(strict_types=1);

namespace JDZ\Captcha\Http;

/**
 * What an HTTP endpoint should send back, framework-free: the consumer maps
 * it onto its own response object (PSR-7, Symfony, plain header()/echo).
 */
final readonly class HttpResult
{
    /**
     * @param array<string,string> $headers lowercase header name => value
     */
    public function __construct(
        public int $status,
        public string $body = '',
        public array $headers = [],
    ) {}
}
