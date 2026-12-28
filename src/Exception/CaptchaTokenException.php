<?php

declare(strict_types=1);

namespace JDZ\Captcha\Exception;

use JDZ\Captcha\Exception\CaptchaException;

/**
 * A token error. The package itself does not throw it.
 */
class CaptchaTokenException extends CaptchaException {}
