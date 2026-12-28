<?php

declare(strict_types=1);

namespace JDZ\Captcha;

use JDZ\Captcha\Exception\CaptchaException;
use JDZ\Captcha\Exception\CaptchaValidationException;
use JDZ\Captcha\Session\CaptchaSessionInterface;
use JDZ\Captcha\Session\NativeSession;

/**
 * The icon CAPTCHA: builds a puzzle (a strip of icons in which one icon is shown the
 * least number of times), draws it with GD, checks the answer and the CSRF token, and
 * keeps its state in a session.
 *
 * Session entries, under the `nameSpace` config key: `<nameSpace>.csrf` (the token),
 * `<nameSpace>.attempts` (the attempt count and lock, one per session) and
 * `<nameSpace>.<id>` (one puzzle each, at most MAX_PUZZLES).
 */
class Captcha
{
    /** The most puzzles a session keeps: past it, a new one drops the oldest. */
    private const int MAX_PUZZLES = 10;

    private CaptchaToken $token;
    /** The state of the current puzzle. */
    private CaptchaData $data;
    private readonly CaptchaSessionInterface $session;
    private readonly string $nS;
    private readonly \Random\Randomizer $random;

    /**
     * Uses a NativeSession (which starts the PHP session) when no adapter is given.
     * Reads the `nameSpace` config key.
     */
    public function __construct(
        private readonly CaptchaConfig $config,
        ?CaptchaSessionInterface $session = null,
    ) {
        $this->session = $session ?? new NativeSession();
        $this->nS = (string) $this->config->get('nameSpace');
        // the default engine is the CSPRNG
        $this->random = new \Random\Randomizer();
    }

    /**
     * Returns the configuration this captcha was built with.
     */
    public function getConfig(): CaptchaConfig
    {
        return $this->config;
    }

    /**
     * Prepares the captcha for the request: reuses the session's CSRF token or makes one,
     * drops expired puzzles from the session and counts the icons of the icon set.
     * Call it before the other methods.
     *
     * @throws CaptchaException When the icon set folder is missing or holds fewer than 10 icon-<n>.png files.
     * @throws \Random\RandomException When the system has no CSPRNG to make the token.
     */
    public function init(): static
    {
        $token = $this->session->get($this->nS . '.csrf');
        $this->token = new CaptchaToken(is_string($token) ? $token : null);

        $this->session->set($this->nS . '.csrf', $this->token->make());

        $this->cleanSessionData();
        $this->checkIconSet();

        return $this;
    }

    /**
     * Returns the CSRF token made by init(); calling it before init() is an error.
     */
    public function getToken(): CaptchaToken
    {
        return $this->token;
    }

    /**
     * Returns the widget settings that differ from the bundled defaults (see CaptchaConfig::getJsConfig()).
     *
     * @return array<string, mixed>
     */
    public function getJsConfig(): array
    {
        return $this->config->getJsConfig();
    }

    /**
     * Initializes the state of a captcha. The amount of icons shown in the captcha image, their positions,
     * which icon is correct and which icon identifiers should be used will all be determined in this function.
     * This information will be stored in the session (the oldest puzzle is dropped once the session
     * holds MAX_PUZZLES). The details required to initialize the client will be returned as a base64
     * encoded JSON string.
     *
     * In case a timeout is detected, no state will be initialized and an error message
     * will be returned, also as a base64 encoded JSON string. Call init() first: it counts the icons.
     *
     * @param string $theme      the icon theme, stored with the puzzle as `<series>/<theme>`
     * @param int    $identifier the puzzle id chosen by the widget
     * @return string base64 of `{"id": <identifier>}`, or of `{"error": 1, "data": <milliseconds left in the lock>}`
     */
    public function getCaptchaData(string $theme, int $identifier): string
    {
        $this->createCaptchaData($identifier);

        // Check if the max attempts limit has been reached and a timeout is active (one count per session).
        if ($tOut = (int) ($this->attempts()['attemptsTimeout'] ?? 0)) {
            if (time() <= $tOut) {
                return base64_encode(json_encode([
                    'error' => 1,
                    'data' => ($tOut - time()) * 1000,
                ]));
            }

            $this->saveAttempts(['attempts' => 0, 'attemptsTimeout' => 0]);
        }

        $minIconAmount = $this->config->getInt('image.amount.min');
        $maxIconAmount = $this->config->getInt('image.amount.max');

        // Determine the number of icons to add to the image.
        $iconAmount = $minIconAmount;
        if ($minIconAmount <> $maxIconAmount) {
            $iconAmount = $this->random->getInt($minIconAmount, $maxIconAmount);
        }

        // Number of times the correct image will be placed onto the placeholder.
        $correctIconAmount = $this->random->getInt(1, (int) $this->config->getArray('sizes')[$iconAmount]['correctMax']);
        $totalIconAmount = $this->calculateIconAmounts($iconAmount, $correctIconAmount);
        $totalIconAmount[] = $correctIconAmount;

        // Icon position and ID information.
        $iconPositions = [];
        $iconIds = [];
        $correctIconId = -1;

        // Create a random 'icon position' order.
        $tempPositions = $this->random->shuffleArray(range(1, $iconAmount));

        // Generate the icon positions/IDs array.
        $i = 0;
        while (count($iconIds) < count($totalIconAmount)) {
            $tempIconId = $this->random->getInt(1, $this->config->getInt('nbIcons'));
            if (!in_array($tempIconId, $iconIds)) {
                $iconIds[] = $tempIconId;

                for ($j = 0; $j < $totalIconAmount[$i]; $j++) {
                    $tempKey = array_pop($tempPositions);
                    $iconPositions[$tempKey] = $tempIconId;
                }

                if ($correctIconId === -1 && min($totalIconAmount) === $totalIconAmount[$i]) {
                    $correctIconId = $tempIconId;
                }

                $i++;
            }
        }

        $this->data->clear();

        $this->data->sets([
            'mode' => $this->config->get('series') . '/' . $theme,
            'icons' => $iconPositions,
            'iconIds' => $iconIds,
            'correctId' => $correctIconId,
            'requested' => false,
        ]);
        $this->capPuzzles($identifier);
        $this->session->set($this->nS . '.' . $this->data->id, $this->data->all());

        return base64_encode(json_encode(['id' => $identifier]));
    }

    /**
     * Checks a submitted form: the id, the honeypot field (present and empty), the CSRF token,
     * that the puzzle under the id was answered right through setSelectedAnswer(), and that the
     * posted selection points at the correct icon. On success the puzzle is removed from the
     * session; a wrong or missing answer spends the puzzle and counts an attempt.
     *
     * @param array<string, mixed> $post the form fields, named by the `fields.*` config keys
     * @return bool always true: every failure throws
     * @throws CaptchaValidationException With code 1 wrong icon, 2 no selection, 3 empty form,
     *   4 missing, unknown or spent id, 5 honeypot missing or filled, 6 bad token.
     */
    public function validate(array $post): bool
    {
        $fields = $this->config->getArray('fields');

        if (empty($post)) {
            throw new CaptchaValidationException($this->message('messages.empty_form'), 3);
        }

        $identifier = Input::int($post[$fields['id']] ?? null);

        if (null === $identifier) {
            throw new CaptchaValidationException($this->message('messages.invalid_id'), 4);
        }

        if (!isset($post[$fields['honeypot']]) || !empty($post[$fields['honeypot']])) {
            throw new CaptchaValidationException($this->message('messages.invalid_id'), 5);
        }

        // a token posted as an array is no token
        $token = $post[$fields['token']] ?? null;
        $token = is_string($token) ? $token : null;

        if (!$this->validateToken($token)) {
            throw new CaptchaValidationException($this->message('messages.form_token'), 6);
        }

        if (false === $this->session->has($this->nS . '.' . $identifier)) {
            throw new CaptchaValidationException($this->message('messages.invalid_id'), 4);
        }

        $this->createCaptchaData($identifier);

        // the slot outlives a spent puzzle (without its icons): no icons, no puzzle
        if (!$this->data->get('icons')) {
            throw new CaptchaValidationException($this->message('messages.invalid_id'), 4);
        }

        if (empty($post[$fields['selection']]) || !is_string($post[$fields['selection']])) {
            throw new CaptchaValidationException($this->message('messages.no_selection'), 2);
        }

        $icons = (array) $this->data->get('icons');

        $selection = array_map(Input::pixel(...), explode(',', $post[$fields['selection']]));
        if (count($selection) === 3 && !in_array(null, $selection, true)) {
            $clickedPosition = $this->determineClickedIcon($selection[0], $selection[1], $selection[2], count($icons));
        }

        if (false === $this->data->get('completed') || !isset($clickedPosition, $icons[$clickedPosition]) || $icons[$clickedPosition] !== $this->data->get('correctId')) {
            $this->spendPuzzle();

            throw new CaptchaValidationException($this->message('messages.wrong_icon'), 1);
        }

        $this->session->remove($this->nS . '.' . $identifier);

        return true;
    }

    /**
     * Records the widget's click (ajax action 2). A click on the correct icon marks the puzzle
     * completed and resets the session's attempt count; any other click spends the puzzle and
     * counts an attempt. Returns false without counting when the payload is incomplete, the
     * session is locked, or no puzzle exists under the id.
     *
     * @param array<string, mixed> $payload the decoded widget payload: `i` puzzle id, `x` and `y`
     *   click position, `w` width the image is displayed at (pixels)
     * @return bool true when the correct icon was clicked
     */
    public function setSelectedAnswer(array $payload): bool
    {
        if (empty($payload)) {
            return false;
        }

        $identifier = Input::int($payload['i'] ?? null);
        $x = Input::pixel($payload['x'] ?? null);
        $y = Input::pixel($payload['y'] ?? null);
        $width = Input::pixel($payload['w'] ?? null);

        if (null === $identifier || null === $x || null === $y || null === $width) {
            return false;
        }

        $this->createCaptchaData($identifier);

        // no answer is taken while the attempts limit holds the captcha locked
        if (($tOut = (int) ($this->attempts()['attemptsTimeout'] ?? 0)) && time() <= $tOut) {
            return false;
        }

        $icons = $this->data->get('icons');

        // no puzzle under that id
        if (!$icons) {
            return false;
        }

        $clickedPosition = $this->determineClickedIcon($x, $y, $width, count($icons));

        if (isset($icons[$clickedPosition]) && $icons[$clickedPosition] === $this->data->get('correctId')) {
            $this->saveAttempts(['attempts' => 0, 'attemptsTimeout' => 0]);
            $this->data->set('completed', true);

            $this->session->set($this->nS . '.' . $this->data->id, $this->data->all());
            return true;
        }

        $this->spendPuzzle();

        return false;
    }

    /**
     * A wrong answer spends the puzzle: its icons and its answer are dropped, so
     * the same id can never be answered again, and the attempt is counted (past
     * the limit, every wrong answer locks again). The count and the lock are the
     * session's (one entry, `<nameSpace>.attempts`), whatever the puzzle id: a client
     * that asks for a new id starts from the same count. A client that drops its
     * session cookie starts a new count.
     */
    private function spendPuzzle(): void
    {
        $attempts = $this->attempts();
        $attempts['attempts'] = (int) ($attempts['attempts'] ?? 0) + 1;

        if ($attempts['attempts'] >= $this->config->getInt('attempts.amount') && $this->config->getInt('attempts.timeout') > 0) {
            $attempts['attemptsTimeout'] = time() + $this->config->getInt('attempts.timeout');
        }

        $this->saveAttempts($attempts);

        $this->data->erase('icons');
        $this->data->erase('iconIds');
        $this->data->sets([
            'correctId' => 0,
            'completed' => false,
        ]);

        $this->session->set($this->nS . '.' . $this->data->id, $this->data->all());
    }

    /**
     * A message of the configuration, '' when it has none.
     */
    private function message(string $key): string
    {
        return (string) $this->config->get($key);
    }

    /**
     * The session's attempt count and lock: `attempts`, and `attemptsTimeout` (a timestamp) once locked.
     *
     * @return array<string, int>
     */
    private function attempts(): array
    {
        $attempts = $this->session->get($this->nS . '.attempts');

        return is_array($attempts) ? $attempts : ['attempts' => 0];
    }

    /**
     * @param array<string, int> $attempts
     */
    private function saveAttempts(array $attempts): void
    {
        $this->session->set($this->nS . '.attempts', $attempts);
    }

    /**
     * Drops the oldest puzzles so that, with the one about to be stored, the session keeps MAX_PUZZLES.
     */
    private function capPuzzles(int $keep): void
    {
        $puzzles = [];
        foreach ($this->session->all() as $key => $value) {
            if (preg_match('/^' . preg_quote($this->nS, '/') . '\.(-?\d+)$/', (string) $key, $m) && (int) $m[1] !== $keep) {
                $puzzles[$key] = is_array($value) ? (int) ($value['ts'] ?? 0) : 0;
            }
        }

        asort($puzzles);

        foreach (array_slice(array_keys($puzzles), 0, max(0, count($puzzles) - (self::MAX_PUZZLES - 1))) as $key) {
            $this->session->remove((string) $key);
        }
    }

    /**
     * Returns a GD image containing the captcha icons, or false on failure.
     * Single use: the puzzle is marked as requested, and the `series` and `theme` config keys
     * are set back to the ones the puzzle was built with.
     * The consuming app is responsible for outputting the image (headers, imagepng, etc.).
     *
     * @throws CaptchaException With code 403 if the image was already requested (prevents replay)
     *   or no live puzzle exists under the id.
     */
    public function getImage(int $identifier): \GdImage|false
    {
        $this->createCaptchaData($identifier);

        if (true === $this->data->get('requested')) {
            throw new CaptchaException('Image already requested', 403);
        }

        if (!$this->data->get('correctId')) {
            throw new CaptchaException('Invalid captcha state', 403);
        }

        $this->data->set('requested', true);
        $this->session->set($this->nS . '.' . $this->data->id, $this->data->all());

        // Restore series/theme from session data for icon path resolution
        $mode = $this->data->get('mode');
        if ($mode && str_contains($mode, '/')) {
            $parts = explode('/', $mode);
            $this->config->set('series', $parts[0]);
            $this->config->set('theme', $parts[1]);
        }

        return $this->generateImage();
    }

    /**
     * Removes the puzzle under the id from the session (e.g. when interaction time expired).
     * The session's attempt count is kept.
     */
    public function invalidate(int $identifier): void
    {
        $this->session->remove($this->nS . '.' . $identifier);
    }

    /**
     * Validates the CSRF token against the one stored in the session, in constant time.
     * Always true when the `token` config key is false.
     *
     * @param string|null $payloadToken the token sent in the payload or the form; null fails
     * @param string|null $headerToken  the X-JdzCaptcha-Token header value; checked only when given
     */
    public function validateToken(?string $payloadToken, ?string $headerToken = null): bool
    {
        if (true === $this->config->getBool('token')) {
            $sessionToken = $this->session->get($this->nS . '.csrf');

            if (!is_string($sessionToken) || '' === $sessionToken) {
                return false;
            }

            // compared in constant time
            if (null !== $headerToken && !hash_equals($sessionToken, $headerToken)) {
                return false;
            }

            return null !== $payloadToken && hash_equals($sessionToken, $payloadToken);
        }

        return true;
    }

    /**
     * Returns a generated image containing the icons for the current captcha instance.
     * It needs a loaded puzzle and skips the single-use check: use getImage().
     * Reads the `placeholder`, `container.*`, `sizes`, `image.*` and `themes.<theme>.border` config keys.
     */
    public function generateImage(): \GdImage|false
    {
        $placeholderPath = (string) realpath((string) $this->config->get('placeholder'));
        $iconPath = $this->config->getIconSetPath();

        $placeholder = imagecreatefrompng($placeholderPath);

        $iconImages = [];
        foreach ($this->data->get('iconIds') as $id) {
            $iconImages[$id] = imagecreatefrompng((string) realpath($iconPath . '/icon-' . $id . '.png'));
        }

        $iconCount = count($this->data->get('icons'));
        $iconSize = (int) $this->config->getArray('sizes')[$iconCount]['size'];
        $iconOffset = (int) ((($this->config->getInt('container.width') / $iconCount) - 30) / 2);
        $iconOffsetAdd = (int) (($this->config->getInt('container.width') / $iconCount) - $iconSize);
        $iconLineSize = (int) ($this->config->getInt('container.width') / $iconCount);

        $rotateEnabled = $this->config->getBool('image.rotate');
        $flipHorizontally = $this->config->getBool('image.flip.horizontally');
        $flipVertically = $this->config->getBool('image.flip.vertically');
        $borderEnabled = $this->config->getBool('image.border');

        if ($borderEnabled) {
            $color = [240, 240, 240];

            $themeName = $this->config->get('theme');
            $themes = $this->config->getArray('themes.' . $themeName);
            if (isset($themes['border']) && is_array($themes['border']) && count($themes['border']) === 3) {
                $color = $themes['border'];
            } else {
                $containerBorder = $this->config->getArray('container.border');
                if (count($containerBorder) === 3) {
                    $color = $containerBorder;
                }
            }

            $borderColor = imagecolorallocate($placeholder, ...array_map(intval(...), array_values($color)));
        }

        $xOffset = $iconOffset;
        for ($i = 0; $i < $iconCount; $i++) {
            $icon = $iconImages[$this->data->get('icons')[$i + 1]];

            if ($rotateEnabled) {
                $degree = $this->random->getInt(1, 4);
                if ($degree !== 4) {
                    $icon = imagerotate($icon, $degree * 90, 0);
                }
            }

            if ($flipHorizontally && $this->random->getInt(1, 2) === 1) {
                imageflip($icon, \IMG_FLIP_HORIZONTAL);
            }

            if ($flipVertically && $this->random->getInt(1, 2) === 1) {
                imageflip($icon, \IMG_FLIP_VERTICAL);
            }

            imagecopy($placeholder, $icon, ($iconSize * $i) + $xOffset, 10, 0, 0, 30, 30);
            $xOffset += $iconOffsetAdd;

            if ($borderEnabled && $i > 0) {
                imageline($placeholder, $iconLineSize * $i, 0, $iconLineSize * $i, 50, $borderColor);
            }
        }

        return $placeholder;
    }

    /**
     * Removes expired captcha session data: puzzles 30 minutes old or more, and any
     * `<nameSpace>.<key>` entry without a timestamp. The csrf and attempts entries stay.
     */
    protected function cleanSessionData(): void
    {
        $sessionData = $this->session->all();

        foreach ($sessionData as $key => $value) {
            $key = (string) $key; // another part of the site may use a number

            if (!preg_match("/^" . preg_quote($this->nS, "/") . "\.(.+)$/", $key, $m)) {
                continue;
            }

            if ('csrf' === $m[1] || 'attempts' === $m[1]) {
                continue;
            }

            $identifier = (int) $m[1];

            if (empty($value['ts'])) {
                $this->session->remove($key);
                continue;
            }

            $data = new CaptchaData($identifier, $value);
            if (true === $data->isExpired()) {
                $this->session->remove($key);
            }
        }
    }

    /**
     * Validates the icon set directory and counts available icons (the icon-<n>.png files),
     * stored in the `nbIcons` config key.
     *
     * @throws CaptchaException When the folder is missing or holds fewer than 10 icons.
     */
    protected function checkIconSet(): void
    {
        $path = $this->config->getIconSetPath();

        if (!$path || !is_dir($path)) {
            throw new CaptchaException('JdzCaptcha icon set not found in ' . $this->config->getIconSetPath(false));
        }

        // only the icon-<n>.png files: an extra file made some puzzles draw a missing icon
        $count = 0;
        foreach (new \FilesystemIterator($path . '/', \FilesystemIterator::SKIP_DOTS) as $file) {
            if ($file->isFile() && preg_match('/^icon-\d+\.png$/', $file->getFilename())) {
                $count++;
            }
        }

        if ($count < 10) {
            throw new CaptchaException('JdzCaptcha icon set has less than 10 icons in ' . $this->config->getIconSetPath(false));
        }

        $this->config->set('nbIcons', $count);
    }

    /**
     * Loads the puzzle stored under the id into $data (a cleared puzzle when the session has none).
     */
    protected function createCaptchaData(int $identifier = 0): void
    {
        $stored = $this->session->get($this->nS . '.' . $identifier);

        $this->data = new CaptchaData($identifier, is_array($stored) ? $stored : []);
    }

    /**
     * Returns the slot (from 1) under a click, given the width the image is displayed at;
     * -1 when the click is outside the image (x beyond 0..width, y beyond 0..50) or a size is not positive.
     */
    protected function determineClickedIcon(int $clickedXPos, int $clickedYPos, int $captchaWidth, int $iconAmount): int
    {
        if ($captchaWidth <= 0 || $iconAmount <= 0 || $clickedXPos < 0 || $clickedXPos > $captchaWidth || $clickedYPos < 0 || $clickedYPos > 50) {
            return -1;
        }

        // slots start at 1: the left edge (x = 0) belongs to the first icon
        return max(1, (int) ceil($clickedXPos / ($captchaWidth / $iconAmount)));
    }

    /**
     * Splits the slots left after the correct icon's between the other icons: in two groups
     * when both stay larger than the correct icon's count (picked at random), else in one.
     *
     * @param int $iconCount         the number of slots in the strip
     * @param int $smallestIconCount how many times the correct icon is shown
     * @return list<int> how many times each other icon is shown
     */
    protected function calculateIconAmounts(int $iconCount, int $smallestIconCount = 1): array
    {
        $remainder = $iconCount - $smallestIconCount;
        $remainderDivided = $remainder / 2;
        $pickDivided = $this->random->getInt(1, 2) === 1;

        if (fmod($remainderDivided, 1) !== 0.0 && $pickDivided) {
            $left = (int) floor($remainderDivided);
            $right = (int) ceil($remainderDivided);

            if ($left > $smallestIconCount && $right > $smallestIconCount) {
                return [$left, $right];
            }
        } elseif ($pickDivided === true && $remainderDivided > $smallestIconCount) {
            return [(int) $remainderDivided, (int) $remainderDivided];
        }

        return [$remainder];
    }
}
