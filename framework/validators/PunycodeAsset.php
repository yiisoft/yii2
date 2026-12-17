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
        $am->checkBasePathPermission();
        $options = $this->publishOptions;
        $options['beforeCopy'] = $options['beforeCopy'] ?? $am->beforeCopy;
        $options['afterCopy'] = $options['afterCopy'] ?? $am->afterCopy;
        $force = $options['forceCopy'] ?? $am->forceCopy;
        $selection = array_intersect_key($options, array_flip(['files', 'only', 'except', 'caseSensitive', 'recursive']));
        $scriptOnly = $selection === [] && !isset($options['beforeCopy']) && !isset($options['afterCopy'])
            && !isset($options['filter']);
        $script = $this->getBrowserScript($this->sourcePath . '/punycode.js');
        $key = is_callable($am->hashCallback)
            ? call_user_func($am->hashCallback, realpath($this->sourcePath))
            : hash('sha256', $script . serialize($selection) . (int) $scriptOnly);
        $target = $am->basePath . DIRECTORY_SEPARATOR . $key;

        if ($scriptOnly) {
            $path = $target . '/punycode.js';
            if (!$force && !is_link($target) && !is_link($path) && is_file($path) && file_get_contents($path) === $script) {
                $this->basePath = $target;
                $this->baseUrl = $am->baseUrl . '/' . $key;
                return;
            }
            $options['files'] = ['punycode.js'];
        }

        // Build on the destination filesystem so publication needs only a rename.
        $name = '.punycode-' . bin2hex(random_bytes(16));
        $tmp = $am->basePath . DIRECTORY_SEPARATOR . $name;
        try {
            $files = $this->copySelection($am, $options, $name, $script);
            // Forced rebuilds replace the previous selection, including files since excluded.
            if (!$scriptOnly && !$force && !is_callable($am->hashCallback)) {
                ksort($files);
                $key = hash('sha256', $key . serialize($files));
                $target = $am->basePath . DIRECTORY_SEPARATOR . $key;
            }
            $this->installDirectory($tmp, $target, $force || $scriptOnly);
            $this->basePath = $target;
            $this->baseUrl = $am->baseUrl . '/' . $key;
        } finally {
            if (is_dir($tmp)) {
                FileHelper::removeDirectory($tmp);
            }
        }
    }

    private function copySelection(AssetManager $am, array $options, string $name, string $script): array
    {
        if ($am->linkAssets && isset($options['files']) && ($options['recursive'] ?? true)
            && !isset($options['beforeCopy']) && !isset($options['afterCopy'])
        ) {
            // A linked "files" entry includes dotfiles inside the selected directory.
            $options['beforeCopy'] = static function () {
                return true;
            };
        }

        $files = [];
        $source = realpath($this->sourcePath) . DIRECTORY_SEPARATOR . 'punycode.js';
        $afterCopy = $options['afterCopy'];
        $options['afterCopy'] = function ($from, $to) use ($source, $script, $am, $afterCopy, &$files) {
            if (is_file($from)) {
                if ($from === $source) {
                    $this->writeBrowserScript($to, $script);
                    $files[$from] = hash('sha256', $script);
                } else {
                    $hash = hash_file('sha256', $from);
                    if ($hash === false || $hash !== hash_file('sha256', $to)) {
                        throw new Exception("Incomplete copy of Punycode asset: $from");
                    }
                    $files[$from] = $hash;
                }
                if ($am->fileMode !== null) {
                    chmod($to, $am->fileMode);
                }
            }
            if ($afterCopy !== null) {
                call_user_func($afterCopy, $from, $to);
                if (isset($files[$from]) && is_file($to)) {
                    clearstatcache(true, $to);
                    $files[$from] .= ':' . fileperms($to);
                }
            }
        };

        // Let AssetManager validate the selection and traverse only permitted directories.
        $publisher = new AssetManager([
            'basePath' => $am->basePath,
            'baseUrl' => $am->baseUrl,
            'dirMode' => $am->dirMode,
            'hashCallback' => static function () use ($name) {
                return $name;
            },
        ]);
        list($path) = $publisher->publish($this->sourcePath, $options);
        FileHelper::createDirectory($path, $am->dirMode);

        return $files;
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

    private function installDirectory(string $tmp, string $dir, bool $replace): void
    {
        $old = $tmp . '.old';
        if (is_link($dir) || ($replace && is_dir($dir))) {
            if (!@rename($dir, $old) && (is_link($dir) || is_dir($dir))) {
                throw new Exception("Failed to replace Punycode assets in $dir");
            }
        }

        // A concurrent publisher may have installed a complete directory first.
        if (!@rename($tmp, $dir) && (!is_dir($dir) || is_link($dir))) {
            if (is_dir($old) && !is_link($old)) {
                rename($old, $dir);
            }
            throw new Exception("Failed to move Punycode assets to $dir");
        }
        if (is_link($old)) {
            FileHelper::unlink($old);
        } elseif (is_dir($old)) {
            FileHelper::removeDirectory($old);
        }
    }
}
