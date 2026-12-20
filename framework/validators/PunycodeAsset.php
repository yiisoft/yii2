<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\validators;

use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\AssetBundle;

/**
 * Provides Punycode for client-side IDN validation by [[EmailValidator]] and [[UrlValidator]].
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class PunycodeAsset extends AssetBundle
{
    private const BROWSER_SCRIPT = 'punycode.browser.js';

    public $sourcePath = '@bower/punycode';
    public $js = [
        'punycode.js',
    ];

    /**
     * {@inheritdoc}
     */
    public function publish($am)
    {
        if (!isset($this->basePath, $this->baseUrl)
            && $this->sourcePath === Yii::getAlias('@bower/punycode', false)
            && $this->js === ['punycode.js']
        ) {
            $options = $this->publishOptions;
            if (array_diff_key($options, ['forceCopy' => true]) === []
                && $am->beforeCopy === null && $am->afterCopy === null
            ) {
                $options['files'] = ['punycode.js'];
            } elseif (!isset($options['files'])) {
                // Reserve the generated file and keep linkAssets from linking the entire directory.
                $options['except'] = (array) ($options['except'] ?? []);
                $options['except'][] = '/' . self::BROWSER_SCRIPT;
            }
            list($path, $url) = $am->publish($this->sourcePath, $options);
            $this->publishBrowserScript($path, $options['forceCopy'] ?? $am->forceCopy, $am->fileMode);
            $this->basePath = $path;
            $this->baseUrl = $url;
            $this->js = [self::BROWSER_SCRIPT];
        }

        parent::publish($am);
    }

    /**
     * Wraps the published CommonJS module for browsers. Reuses the generated script
     * while it is at least as recent as both the source and this asset bundle.
     * @param string $path published asset directory
     * @param bool $force whether to regenerate the script regardless of its modification time
     * @param int|null $fileMode permissions for the script, or null to inherit the source permissions
     * @throws InvalidConfigException if the source script was excluded from publication
     * @throws Exception if the directory is linked or the script cannot be read or published
     */
    private function publishBrowserScript(string $path, bool $force, ?int $fileMode): void
    {
        $source = $path . '/punycode.js';
        $target = $path . '/' . self::BROWSER_SCRIPT;
        if (!is_file($source)) {
            throw new InvalidConfigException("Missing published asset: $source. Check the PunycodeAsset publishOptions.");
        }
        if (!$force && is_file($target) && filemtime($target) >= max(filemtime($source), filemtime(__FILE__))) {
            return;
        }

        // Never write through a directory symlink into the installed package.
        if (is_link($path)) {
            throw new Exception("Cannot write the Punycode browser script in a linked directory: $path");
        }
        $code = file_get_contents($source);
        if ($code === false) {
            throw new Exception("Failed to read Punycode asset: $source");
        }
        // Keep the CommonJS module local even when scripts are concatenated.
        $script = ";(function (module) {\n" . $code . "\nwindow.punycode = window.punycode || module.exports;\n})({});\n";
        $tmp = $target . '.' . bin2hex(random_bytes(8));
        try {
            if (file_put_contents($tmp, $script) !== strlen($script)
                || !chmod($tmp, $fileMode ?? (fileperms($source) & 0777))
                || !rename($tmp, $target)
            ) {
                throw new Exception("Failed to publish Punycode asset: $target");
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }
}
