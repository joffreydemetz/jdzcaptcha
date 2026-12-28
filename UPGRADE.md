# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.3`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.3` branch.

A site that builds a `Captcha`, answers with `CaptchaHttpHandler` and calls `validate()` on the form changes one thing: `->config` becomes `->getConfig()`.

### Requirements

- PHP 8.5 or later.
- `jdz/data` 3.0; `symfony/yaml` 7.4 or 8.1; `symfony/http-foundation` 7.4 or 8.2 for `SymfonySession`.

### Changed

- `Captcha::$config`, `$token` and `$data` are private. Read the configuration with `getConfig()` and the token with `getToken()`:

  ```php
  $captcha->config->get('fields.token');      // 2.x
  $captcha->getConfig()->get('fields.token'); // 3.0
  ```

  A subclass reads them the same way; the state of the current puzzle (`$data`) has no accessor.
- `CaptchaToken` takes the value only, `new CaptchaToken(?string $value = null)`, and `$length`, `$active` and `$value` are gone: read the token with `make()` or `(string) $token`.
- `CaptchaToken`, `CaptchaResponse` and `HttpResult` are `final`.

### Removed

| Removed | Use |
|---|---|
| `CaptchaToken::validate()` (deprecated since 2.3.0) | `Captcha::validateToken()` |

### Types

Every file declares `strict_types=1`. `CaptchaConfig::loadFromFile()` and `CaptchaData::clear()` return `static`: a subclass that overrides one must declare the same type.
