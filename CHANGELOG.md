# Changelog

## 3.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6) and `jdz/data ^3.0`; `symfony/yaml` and `symfony/http-foundation` 8 are accepted next to 7.4. Read [UPGRADE.md](UPGRADE.md) before moving from 2.x. The puzzles, the images and the answers of the endpoints do not change.

- `Captcha::$config`, `$token` and `$data` are private: `getConfig()`, `getToken()`.
- `CaptchaToken` holds the token only: `new CaptchaToken($value)`, `make()`, `(string)`. `validate()`, deprecated since 2.3.0, and the `$active` flag it read are removed: `Captcha::validateToken()` is the check.
- `CaptchaResponse` and `HttpResult` are `final readonly`, `CaptchaToken` is `final`; `CaptchaData::$id` is readonly.
- Every file declares `strict_types=1`. Input of another shape stays a refusal: a payload or a token that is no text is a 400, a session entry the site or an older version left in another shape is read as none.
- `CaptchaException::toJson()` replaces a byte that is not UTF-8 (`json_encode()` gave `false`, so an empty answer).
- `CaptchaConfig::loadFromFile()` keeps the parser's exception as the previous one.
- `NativeSession::all()` and `PsrSession::all()` return `[]` when no session is open.
- PHPUnit 13.

## 2.3.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- **Security — attempt limiting per session**: the attempt count and the lock are one session entry, `<nameSpace>.attempts`, whatever the puzzle id. They lived in each puzzle's slot, and the id is the client's choice, so a bot that asked for a new id after each wrong answer started from zero and was never locked. A client that drops its session cookie still starts a new count. A puzzle slot written by 2.2 loses its old `attempts` / `attemptsTimeout` keys the next time it is used.
- **Security — puzzles capped**: a session keeps at most 10 puzzles, whatever their ids (negative ones included); a new one drops the oldest. Each new id added a slot that stayed for 30 minutes.
- **Security**: the CSRF token is compared with `hash_equals()`. `CaptchaToken::make()` uses `random_bytes()` alone: the guessable `md5(uniqid())` fallback is gone (`random_bytes()` fails only on a system without a CSPRNG, and then throws). Icon counts, ids, positions, rotations and flips are drawn with `Random\Randomizer` (the CSPRNG) instead of `mt_rand()` / `shuffle()`.
- Numbers in a request are range-checked: an identifier or a click no int can hold (`{"i": 1e30}`) is refused (400, or a wrong answer) instead of being cast. PHP 8.5 warned on that cast, once per request. A click with a fraction of a pixel still counts.
- `validate()`: a token posted as an array is a wrong token (`CaptchaValidationException`, code 6); it was a `TypeError`.
- `CaptchaHttpHandler::image()`: no `imagedestroy()` call (deprecated in PHP 8.5; the image is freed when it goes out of scope).
- The icon set counts only its `icon-<n>.png` files: another file in a site's icon folder made some puzzles draw a missing icon (a broken image).
- Icon amounts are ints (`floor()` / `ceil()` gave floats, compared with `===`).
- `Captcha::getConfig()` is new. The public properties `$config`, `$token` and `$data` and `CaptchaToken::validate()` are `@deprecated`; 3.0.0 makes the properties private and removes the method.
- The session test sets `session.use_strict_mode` itself: PHP 8.6 turns it on, and it rejects the id the test chooses. `NativeSession` never chooses an id, so it is not affected.
- composer.json: `symfony/yaml ^7.4.23` and, for the tests and the `SymfonySession` adapter, `symfony/http-foundation ^7.4.27`: the releases that fix their advisories. PHPUnit fails on a deprecation.
- Docblocks on the public API. README: every option, how options are set, what the attempt limit does, the widget (npm `jdzcaptcha`); the changelog moved to this file.

## 2.2.2 — 2026-10-11

- **Security**: a wrong answer spends the puzzle. A wrong click (`setSelectedAnswer()`) or a wrong form post (`validate()`) drops the puzzle's icons and answer, so the same id answered again is refused (`validate()`: code 4, "Invalid Captcha ID"); the attempt is counted either way.
- `SymfonySession::has()` reads a stored `null` as absent, like the Native and PSR adapters.

## 2.2.1 — 2026-10-10

- Answers are refused while the captcha is locked out, and every wrong answer past the limit locks again.
- A malformed or out-of-range click is a wrong answer instead of a PHP error.
- Session cleaning quotes the namespace.

## 2.2.0 — 2026-09-09

- `CaptchaHttpHandler::image()` maps unexpected failures to 400.

## 2.1.0 — 2026-09-05

- HTTP layer: `Http\CaptchaHttpHandler` + `Http\HttpResult`.

## 2.0.0 to 2.0.5 — 2026-04-06 to 2026-08-15

- 2.0.0: version 2, PHP 8.2. Then the default endpoint paths, the demo page link, and the MIT license (2.0.4, 2.0.5).
