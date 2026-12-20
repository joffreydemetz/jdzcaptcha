# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.3`: 2.3.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.3` branch.

### Requirements

- PHP 8.5 or later.
- PHPUnit 13 for the package's own tests.

### Types

Every file declares `strict_types=1`, and the untyped parameters and returns get a type: `CaptchaConfig::loadFromFile()` and `CaptchaData::clear()` return `static`. A subclass that overrides a method must declare the same types.

### Changed

- `Captcha::$config`, `$token` and `$data` are private. Read the configuration with `getConfig()` and the token with `getToken()`:

  ```php
  $captcha->config->get('fields.token');      // 2.x
  $captcha->getConfig()->get('fields.token'); // 3.0
  ```

- `CaptchaToken::$length`, `$active` and `$value` are private: read the token with `make()` or `(string) $token`.

### Removed

| Removed | Use |
|---|---|
| `CaptchaToken::validate()` (deprecated since 2.3.0) | `Captcha::validateToken()` |
