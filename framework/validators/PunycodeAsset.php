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
use yii\web\AssetManager;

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
            $this->publishBrowserScript($am);
        }
        parent::publish($am);
    }

    private function publishBrowserScript(AssetManager $am): void
    {
        $options = $this->publishOptions;
        $selection = array_intersect_key($options, array_flip(['files', 'only', 'except', 'caseSensitive', 'recursive']));
        $beforeCopy = $options['beforeCopy'] ?? $am->beforeCopy;
        $afterCopy = $options['afterCopy'] ?? $am->afterCopy;
        $publisher = clone $am;
        if ($selection === [] && $beforeCopy === null && $afterCopy === null && !isset($options['filter'])) {
            $dir = $this->stageScript();
        } else {
            $source = realpath($this->sourcePath) . DIRECTORY_SEPARATOR . 'punycode.js';
            $options['afterCopy'] = function ($from, $to) use ($source, $afterCopy) {
                if ($from === $source) {
                    $this->writeBrowserScript($to, $this->getBrowserScript($to));
                }
                if ($afterCopy !== null) {
                    call_user_func($afterCopy, $from, $to);
                }
            };
            // A forced rebuild must replace the previous selection at the same URL.
            if ($options['forceCopy'] ?? $am->forceCopy) {
                $options['atomicCopy'] = true;
                list($this->basePath, $this->baseUrl) = $publisher->publish($this->sourcePath, $options);
                return;
            }

            $options['beforeCopy'] = $beforeCopy;
            $dir = $this->stageSelection($options, $selection);
        }

        // The staged files are already filtered. Public URLs must survive runtime cleanup.
        $publisher->beforeCopy = static function () {
            return true;
        };
        $publisher->afterCopy = null;
        list($this->basePath, $this->baseUrl) = $publisher->publish($dir, [
            'atomicCopy' => true,
            'forceCopy' => $options['forceCopy'] ?? $am->forceCopy,
        ]);
    }

    private function stageScript(): string
    {
        $script = $this->getBrowserScript($this->sourcePath . '/punycode.js');
        $dir = Yii::getAlias('@runtime/punycode/') . hash('sha256', $script);
        if (!is_dir($dir)) {
            $tmp = $dir . '.tmp-' . bin2hex(random_bytes(8));
            try {
                FileHelper::createDirectory($tmp);
                $this->writeBrowserScript($tmp . '/punycode.js', $script);
                $this->installDirectory($tmp, $dir);
            } finally {
                if (is_dir($tmp)) {
                    FileHelper::removeDirectory($tmp);
                }
            }
        }

        return $dir;
    }

    private function stageSelection(array $options, array $selection): string
    {
        // Validate and filter the original package once, before hashing any auxiliary files.
        $root = Yii::getAlias('@runtime/punycode');
        $tmp = $root . '/tmp-' . bin2hex(random_bytes(8));
        FileHelper::createDirectory($tmp);
        try {
            $staging = new AssetManager(['basePath' => $tmp, 'baseUrl' => '']);
            list($stage) = $staging->publish($this->sourcePath, $options);
            FileHelper::createDirectory($stage);
            $paths = FileHelper::findFiles($stage);
            sort($paths);
            $key = serialize($selection);
            foreach ($paths as $path) {
                $key .= substr($path, strlen($stage)) . hash_file('sha256', $path);
            }
            $dir = $root . '/' . hash('sha256', $key);
            if (!is_dir($dir)) {
                $this->installDirectory($stage, $dir);
            }

            return $dir;
        } finally {
            FileHelper::removeDirectory($tmp);
        }
    }

    private function getBrowserScript(string $path): string
    {
        $source = file_get_contents($path);
        if ($source === false) {
            throw new Exception("Failed to read Punycode asset: $path");
        }

        // Keep CommonJS declarations local, even when concatenated with other assets.
        return ";(function (module) {\n" . $source . "\nwindow.punycode = window.punycode || module.exports;\n})({});\n";
    }

    private function writeBrowserScript(string $path, string $script): void
    {
        if (file_put_contents($path, $script) !== strlen($script)) {
            throw new Exception("Failed to write Punycode asset: $path");
        }
    }

    private function installDirectory(string $tmp, string $dir): void
    {
        // A concurrent request may already have published the same contents.
        if (!@rename($tmp, $dir) && !is_dir($dir)) {
            throw new Exception("Failed to move Punycode assets to $dir");
        }
    }
}
