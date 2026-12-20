# JDZ Captcha

A PHP icon-based CAPTCHA library. Instead of distorted text, users identify and select the image displayed the least number of times in a randomized grid of icons.

See [jdzcaptcha.joffreydemetz.com](https://jdzcaptcha.joffreydemetz.com) for more information on the PHP/JS implementation. The browser widget is the npm package [`jdzcaptcha`](https://www.npmjs.com/package/jdzcaptcha) (source: [jizy-captcha](https://github.com/joffreydemetz/jizy-captcha)); this package is its server side.

## Requirements

- PHP >= 8.2, tested on 8.2 to 8.6 (3.0.0 will require PHP 8.5: see [UPGRADE.md](UPGRADE.md))
- GD extension (`ext-gd`)
- [`jdz/data`](https://jdz.joffreydemetz.com/data) ^2.0
- `symfony/yaml` ^7.4.23
- Optional: `symfony/http-foundation` ^7.4.27 for the `SymfonySession` adapter

## Installation

```bash
composer require jdz/jdzcaptcha
```

## Quick Start

```php
use JDZ\Captcha\Captcha;
use JDZ\Captcha\CaptchaConfig;

$config = new CaptchaConfig();
$captcha = new Captcha($config);
$captcha->init();
```

### HTTP Endpoints

The widget talks to three endpoints. `JDZ\Captcha\Http\CaptchaHttpHandler`
implements them framework-free; each method returns a `JDZ\Captcha\Http\HttpResult`
(`status`, `body`, lowercase `headers`) that your controller maps onto its own
response type (PSR-7, Symfony, or plain `header()` / `echo`):

| Route | Handler call |
|-------|--------------|
| `POST /captcha/load` | `load()` — the widget configuration (JSON) |
| `GET /captcha/request?payload=…` | `image($payload)` — the single-use challenge image (PNG) |
| `POST /captcha/request` | `action($rawBody, $headerToken)` — image hashes, answer selection, interaction timeout |

```php
use JDZ\Captcha\Http\CaptchaHttpHandler;

$handler = new CaptchaHttpHandler($captcha);
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

$result = match (true) {
    '/captcha/load' === $path => $handler->load(),
    'GET' === $_SERVER['REQUEST_METHOD'] => $handler->image($_GET['payload'] ?? ''),
    default => $handler->action((string) file_get_contents('php://input'), $_SERVER['HTTP_X_JDZCAPTCHA_TOKEN'] ?? ''),
};

http_response_code($result->status);
foreach ($result->headers as $name => $value) {
    header($name . ': ' . $value);
}
echo $result->body;
```

An invalid or replayed image request answers 403; any other bad input (or an
unexpected failure) answers 400. Transport concerns stay with you: no-cache
headers on the image, CORS, and so on. The paths are configurable (`path`,
`loaderPath`).

### Lower-level API

The handler is built on these `Captcha` methods, which you can also call
directly:

```php
// Generate captcha data for a theme (returns base64-encoded JSON)
$data = $captcha->getCaptchaData('light', 1);

// Generate the image (\GdImage, or false)
$image = $captcha->getImage(1);
```

### Handling User Selection (AJAX)

```php
$result = $captcha->setSelectedAnswer([
    'i' => 1,     // captcha identifier
    'x' => 100,   // click x position
    'y' => 25,    // click y position
    'w' => 320,   // container width
]);
// Returns true if the correct icon was selected
```

### Form Validation

```php
use JDZ\Captcha\Exception\CaptchaValidationException;

try {
    $captcha->validate($_POST);
    // Captcha passed
} catch (CaptchaValidationException $e) {
    // Captcha failed
    echo $e->getMessage();
}
```

## Session Adapters

The library ships with three session adapters:

**Native PHP session** (default):
```php
$captcha = new Captcha($config); // uses NativeSession automatically
```

**Symfony**:
```php
use JDZ\Captcha\Session\SymfonySession;

$adapter = new SymfonySession($symfonySession);
$captcha = new Captcha($config, $adapter);
```

**PSR-7/15** (Slim, Mezzio):
```php
use JDZ\Captcha\Session\PsrSession;

$captcha = new Captcha($config, new PsrSession());
```

You can also implement `CaptchaSessionInterface` for any other framework.

## Configuration

`CaptchaConfig` starts from the defaults of `assets/config.yml`. Change an option with `set()` (dot notation), or merge a YAML file over the defaults with `loadFromFile()`; read the configuration back from a `Captcha` with `getConfig()`:

```php
$config = new CaptchaConfig();
$config->loadFromFile('/path/to/config.yaml');
$config->set('iconPath', __DIR__ . '/assets/icons');

$captcha = new Captcha($config);
$tokenField = $captcha->getConfig()->get('fields.token');
```

### Available Options

| Option | Default | Description |
|--------|---------|-------------|
| `lang` | `'en'` | Language code |
| `nameSpace` | `'jdzcaptcha'` | Prefix of the session keys |
| `iconPath` | `''` | Folder of the icon sets: `<iconPath>/<series>/<theme>/icon-1.png` … `icon-<n>.png`, at least 10; other files are ignored |
| `placeholder` | `''` | The PNG the icons are drawn on |
| `token` | `true` | Enable CSRF token validation |
| `series` | `'streamline'` | Icon package |
| `theme` | `'light'` | Color variant (`light`, `dark`) |
| `path` | `'/captcha/request/'` | Endpoint for the image and the ajax actions |
| `loaderPath` | `'/captcha/load/'` | Endpoint for the widget configuration |
| `container.width` | `320` | Container width in pixels |
| `image.amount.min` | `5` | Minimum icons in grid |
| `image.amount.max` | `8` | Maximum icons in grid |
| `image.rotate` | `true` | Randomly rotate icons |
| `image.flip.horizontally` | `true` | Random horizontal flip |
| `image.flip.vertically` | `true` | Random vertical flip |
| `image.border` | `true` | Draw divider lines |
| `attempts.amount` | `3` | Max attempts before timeout |
| `attempts.timeout` | `60` | Timeout duration in seconds |
| `security.clickDelay` | `500` | Min delay between clicks (ms) |
| `security.hoverDetection` | `true` | Detect hover behavior |
| `security.invalidateTime` | `12000` | Captcha expiration time (ms) |
| `security.*` | | Also `enableInitialMessage`, `initializeDelay`, `selectionResetDelay`, `loadingAnimationDelay` (widget timings, ms) |
| `fields.selection`, `fields.id`, `fields.honeypot`, `fields.token` | `_jdzc-hf-se`, `_jdzc-hf-id`, `_jdzc-hf-hp`, `_jdzc-token` | Names of the hidden form fields `validate()` reads |
| `messages.*` | English | The error messages of `validate()` and the widget's texts |
| `sizes.<n>` | `5`–`8` | Per number of icons: `size` (px) and `correctMax` (how many times the answer may be shown) |
| `themes.<theme>.border` | | `[r, g, b]` of the divider lines for a theme (else `container.border`, else light grey) |
| `fontFamily`, `credits`, `debug` | `''`, `show`, `false` | Passed to the widget |

## Security Features

- **CSRF token protection** - Configurable token-based protection
- **Honeypot field** - Hidden field to detect bots
- **Attempt limiting** - `attempts.amount` wrong answers lock the session for `attempts.timeout` seconds, whatever the puzzle id; a wrong answer (a click or a form post) spends the puzzle, so each puzzle gets one try and the widget loads a new one. The count belongs to the session: a client that drops its session cookie starts a new one
- **Puzzle cap** - A session keeps at most 10 puzzles; a new one drops the oldest
- **Click delay** - Minimum delay between clicks to deter automation
- **Hover detection** - Detects human mouse behavior
- **Session expiration** - Captcha data expires after 30 minutes
- **Single-use images** - Each image can only be requested once

## Frontend Integration

The widget is the npm package [`jdzcaptcha`](https://www.npmjs.com/package/jdzcaptcha): it loads its configuration from `loaderPath` and talks to `path` (see HTTP Endpoints). Retrieve the JavaScript configuration and the token for the page:

```php
$jsConfig = $captcha->getJsConfig(); // returns only non-default values
$token = $captcha->getToken()->make();
```

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) lists what 3.0.0 changes.

## Acknowledgements

This project was initially inspired by [IconCaptcha v3.1.1](https://github.com/fabianwennink/IconCaptcha-PHP).

## License

MIT - Copyright (c) 2018-present Joffrey Demetz. See [LICENSE](LICENSE) for details.
