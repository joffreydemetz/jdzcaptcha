<?php

declare(strict_types=1);

namespace JDZ\Captcha\Tests;

use JDZ\Captcha\CaptchaData;
use PHPUnit\Framework\TestCase;

class CaptchaDataTest extends TestCase
{
    public function testConstructorWithEmptyData(): void
    {
        $data = new CaptchaData(42);

        $this->assertEquals(42, $data->id);
        $this->assertEquals(0, $data->get('correctId'));
        $this->assertFalse($data->get('requested'));
        $this->assertFalse($data->get('completed'));
        $this->assertNull($data->get('attempts'), '2.3.0: the attempt count is per session');
        $this->assertNotEmpty($data->get('ts'));
    }

    public function testClear(): void
    {
        $data = new CaptchaData(1, [
            'correctId' => 5,
            'requested' => true,
            'completed' => true,
            'attempts' => 3,
            'attemptsTimeout' => time(),
            'ts' => time() - 3600,
        ]);

        $data->clear();

        $this->assertEquals(0, $data->get('correctId'));
        $this->assertFalse($data->get('requested'));
        $this->assertFalse($data->get('completed'));
        // 2.3.0: a 2.2 slot's attempt keys are dropped (the count is per session)
        $this->assertNull($data->get('attempts'));
        $this->assertNull($data->get('attemptsTimeout'));
        // ts should be reset to current time
        $this->assertEqualsWithDelta(time(), $data->get('ts'), 2);
    }

    public function testIsExpiredReturnsFalseForRecent(): void
    {
        $data = new CaptchaData(1, ['ts' => time()]);
        $this->assertFalse($data->isExpired());
    }

    public function testIsExpiredReturnsTrueForOld(): void
    {
        $data = new CaptchaData(1, ['ts' => time() - (31 * 60)]); // 31 minutes ago
        $this->assertTrue($data->isExpired());
    }
}
