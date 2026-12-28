<?php

declare(strict_types=1);

namespace JDZ\Captcha\Exception;

use JDZ\Captcha\Exception\CaptchaException;

/**
 * Thrown by Captcha::validate() when a submitted form fails; the code says which check (see validate()).
 */
class CaptchaValidationException extends CaptchaException {}
