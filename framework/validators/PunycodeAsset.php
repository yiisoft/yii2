<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\validators;

use Yii;
use yii\base\Exception;
use yii\helpers\FileHelper;
use yii\web\AssetBundle;

/**
 * Provides Punycode for client-side IDN validation by [[EmailValidator]] and [[UrlValidator]].
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class PunycodeAsset extends AssetBundle
{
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
            // Published URLs must survive runtime cleanup, even when other bundles use symlinks.
            $publisher = clone $am;
            $publisher->linkAssets = false;
            list($this->basePath, $this->baseUrl) = $publisher->publish(
                $this->getBrowserScriptDirectory($am->beforeCopy !== null || $am->afterCopy !== null),
                $this->publishOptions
            );
        }
        parent::publish($am);
    }

    private function getBrowserScriptDirectory(bool $hasCopyCallbacks): string
    {
        // Keep CommonJS declarations local, even when concatenated with other assets.
        $path = $this->sourcePath . '/punycode.js';
        $source = file_get_contents($path);
        if ($source === false) {
            throw new Exception("Failed to read Punycode asset: $path");
        }
        $script = ";(function (module) {\n" . $source . "\nwindow.punycode = window.punycode || module.exports;\n})({});\n";

        // Keep callbacks out of the cache key because they may be closures.
        $selection = array_intersect_key(
            $this->publishOptions,
            array_flip(['files', 'only', 'except', 'caseSensitive', 'recursive'])
        );
        $includePackage = $hasCopyCallbacks || $selection !== []
            || isset($this->publishOptions['filter'])
            || isset($this->publishOptions['beforeCopy'])
            || isset($this->publishOptions['afterCopy']);
        if (isset($selection['files'])) {
            $includePackage = $selection['files'] !== ['punycode.js'];
        }

        $key = $script;
        if ($includePackage) {
            // Let AssetManager validate and filter the selection. Never use unchecked option values as paths.
            $paths = FileHelper::findFiles($this->sourcePath);
            sort($paths);
            $key .= serialize($selection);
            foreach ($paths as $path) {
                $key .= $path . hash_file('sha256', $path);
            }
        }

        $dir = Yii::getAlias('@runtime/punycode/') . hash('sha256', $key);
        if (!is_dir($dir)) {
            $tmp = $dir . '.tmp-' . bin2hex(random_bytes(8));
            try {
                if (!@FileHelper::createDirectory($tmp) && !is_dir($tmp)) {
                    throw new Exception("Failed to create directory: $tmp");
                }
                if ($includePackage) {
                    FileHelper::copyDirectory($this->sourcePath, $tmp, ['except' => ['/punycode.js']]);
                }
                if (file_put_contents($tmp . '/punycode.js', $script) !== strlen($script)) {
                    throw new Exception("Failed to write Punycode asset in $tmp");
                }
                // A concurrent request may already have published the same contents.
                if (!@rename($tmp, $dir) && !is_dir($dir)) {
                    throw new Exception("Failed to move Punycode assets to $dir");
                }
            } finally {
                if (is_dir($tmp)) {
                    FileHelper::removeDirectory($tmp);
                }
            }
        }

        return $dir;
    }
}
