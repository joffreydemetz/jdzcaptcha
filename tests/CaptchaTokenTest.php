<?php

declare(strict_types=1);

namespace JDZ\Captcha\Tests;

use JDZ\Captcha\CaptchaToken;
use PHPUnit\Framework\TestCase;

class CaptchaTokenTest extends TestCase
{
    public function testMakeGeneratesToken(): void
    {
        $token = new CaptchaToken();
        $value = $token->make();

        $this->assertNotEmpty($value);
        $this->assertEquals(40, strlen($value)); // 20 bytes = 40 hex chars
    }

    public function testMakeReturnsSameValueOnSecondCall(): void
    {
        $token = new CaptchaToken();
        $first = $token->make();
        $second = $token->make();

        $this->assertSame($first, $second);
    }

    public function testMakeReturnsExistingValue(): void
    {
        $token = new CaptchaToken('existing-token');
        $this->assertEquals('existing-token', $token->make());
    }

    public function testTheTokenAsText(): void
    {
        $token = new CaptchaToken();
        $this->assertSame('', (string) $token);
        $this->assertSame($token->make(), (string) $token);
    }
}
