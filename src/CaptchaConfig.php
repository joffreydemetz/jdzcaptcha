<?php

namespace JDZ\Captcha;

use JDZ\Captcha\Exception\CaptchaException;
use JDZ\Utils\Data as jData;
use Symfony\Component\Yaml\Yaml;

/**
 * The captcha settings: the bundled assets/config.yml flattened to dot keys
 * (`image.amount.min`), with `iconPath` and `placeholder` pointing at the bundled assets.
 * The values at construction are kept as the defaults getJsConfig() compares against.
 */
class CaptchaConfig extends jData
{
    private jData $defaults;

    /**
     * Loads the bundled config and sets `iconPath` and `placeholder` to the bundled assets.
     *
     * @throws CaptchaException When the bundled config cannot be parsed.
     */
    public function __construct()
    {
        $configFilePath = realpath(__DIR__ . '/../assets/config.yml');

        $this->loadFromFile($configFilePath);
        $this->set('iconPath', __DIR__ . '/../assets/jdzcaptcha');
        $this->set('placeholder', __DIR__ . '/../assets/jdzcaptcha/placeholder.png');

        $this->defaults = new jData();
        $this->defaults->sets($this->all());
    }

    /**
     * Merges a YAML file into the config, its keys flattened to dot paths.
     *
     * @return $this
     * @throws CaptchaException When the file cannot be read or parsed.
     */
    public function loadFromFile(string $path)
    {
        try {
            $data = (array) Yaml::parseFile($path);
            $this->sets($this->toDot($data));
        } catch (\Throwable $e) {
            throw new CaptchaException('Unable to parse the YAML application config : ' . $e->getMessage());
        }

        return $this;
    }

    /**
     * Flattens a nested array to dot keys: `['a' => ['b' => 1]]` becomes `['a.b' => 1]`.
     */
    public function toDot(array $data): array
    {
        return $this->flatten($data);
    }

    /**
     * Returns the icon set folder `<iconPath>/<series>/<theme>`: resolved by realpath()
     * ('' when it does not exist), or as built when $resolve is false.
     */
    public function getIconSetPath(bool $resolve = true): string
    {
        $path = $this->get('iconPath')
          . '/' . $this->get('series')
          . '/' . $this->get('theme');

        return $resolve ? (realpath($path) ?: '') : $path;
    }

    /**
     * Checks that the icon set folder (`iconPath`, `series`, `theme`) and the `placeholder` file exist.
     *
     * @throws CaptchaException When either is missing.
     */
    public function check(): void
    {
        $iconSetPath = $this->getIconSetPath();
        if (!$iconSetPath || !is_dir($iconSetPath)) {
            throw new CaptchaException('Invalid iconPath: ' . $this->getIconSetPath(false));
        }

        $placeholder = realpath($this->get('placeholder'));
        if (!$placeholder || !is_file($placeholder)) {
            throw new CaptchaException('Invalid placeholder path: ' . $this->get('placeholder'));
        }
    }

    /**
     * Returns the settings the JavaScript widget reads (`path`, `fontFamily`, `series`, `theme`,
     * `credits`, `fields.*`, the widget's `messages.*`, `security.*`, `token`) whose value differs
     * from the bundled default, as a nested array.
     *
     * @return array<string, mixed>
     */
    public function getJsConfig(): array
    {
        $jsConfigVars = [
            'path',
            'fontFamily',
            'series',
            'theme',
            'credits',
            'fields.selection',
            'fields.id',
            'fields.honeypot',
            'fields.token',
            'messages.initialization.verify',
            'messages.initialization.loading',
            'messages.header',
            'messages.correct',
            'messages.incorrect.title',
            'messages.incorrect.subtitle',
            'messages.timeout.title',
            'messages.timeout.subtitle',
            // -- integers
            'security.clickDelay',
            'security.initializeDelay',
            'security.selectionResetDelay',
            'security.loadingAnimationDelay',
            'security.invalidateTime',
            // -- booleans
            'token',
            'security.hoverDetection',
            'security.enableInitialMessage',
        ];

        $jsConfig = new jData();
        foreach ($jsConfigVars as $var) {
            if ($this->get($var) !== $this->defaults->get($var)) {
                $jsConfig->set($var, $this->get($var));
            }
        }

        return $jsConfig->all();
    }
}
