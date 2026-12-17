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
            list($this->basePath, $this->baseUrl) = $am->publish($this->getBrowserScriptDirectory(), $this->publishOptions);
        }
        parent::publish($am);
    }

    private function getBrowserScriptDirectory(): string
    {
        // Keep CommonJS declarations local, even when concatenated with other assets.
        $path = $this->sourcePath . '/punycode.js';
        $source = file_get_contents($path);
        if ($source === false) {
            throw new Exception("Failed to read Punycode asset: $path");
        }
        $script = ";(function (module) {\n" . $source . "\nwindow.punycode = window.punycode || module.exports;\n})({});\n";

        // Stage the script separately so linkAssets never writes through a symlink into vendor.
        $dir = Yii::getAlias('@runtime/punycode/') . hash('sha256', $script);
        $file = $dir . '/punycode.js';
        if (!is_file($file)) {
            if (!@FileHelper::createDirectory($dir) && !is_dir($dir)) {
                throw new Exception("Failed to create directory: $dir");
            }
            $tmp = $dir . '/.punycode-' . bin2hex(random_bytes(8));
            try {
                if (file_put_contents($tmp, $script) !== strlen($script) || !rename($tmp, $file)) {
                    throw new Exception("Failed to write Punycode asset: $file");
                }
            } finally {
                if (is_file($tmp)) {
                    FileHelper::unlink($tmp);
                }
            }
        }

        return $dir;
    }
}
