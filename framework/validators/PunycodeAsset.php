<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\validators;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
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
            if (get_class($am) === AssetManager::class && !$force && !is_link($target)
                && !is_link($path) && is_file($path) && file_get_contents($path) === $script
            ) {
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
            $this->copySelection($am, $options, $name, $script);
            // Forced rebuilds replace the previous selection, including files since excluded.
            if (!$scriptOnly && !$force && !is_callable($am->hashCallback)) {
                $key = $this->hashSelection($tmp);
                $target = $am->basePath . DIRECTORY_SEPARATOR . $key;
            }
            $parent = dirname($target);
            if (!FileHelper::createDirectory($parent, $am->dirMode) && !is_dir($parent)) {
                throw new Exception("Failed to create Punycode asset directory: $parent");
            }
            $this->installDirectory($tmp, $target, $force);
            $this->basePath = $target;
            $this->baseUrl = $am->baseUrl . '/' . $key;
        } finally {
            if (is_dir($tmp)) {
                $this->removeCopy($tmp);
            }
        }
    }

    private function copySelection(AssetManager $am, array $options, string $name, string $script): void
    {
        if ($am->linkAssets && isset($options['files']) && ($options['recursive'] ?? true)
            && !isset($options['beforeCopy']) && !isset($options['afterCopy'])
        ) {
            // Linked directory entries include dotfiles and empty subdirectories.
            $options['beforeCopy'] = static function ($from, $to) use ($am) {
                if (is_dir($from)) {
                    FileHelper::createDirectory($to, $am->dirMode);
                }
                return true;
            };
        }

        $source = realpath($this->sourcePath) . DIRECTORY_SEPARATOR . 'punycode.js';
        $afterCopy = $options['afterCopy'];
        $options['afterCopy'] = function ($from, $to) use ($source, $script, $am, $afterCopy) {
            if (is_file($from)) {
                if ($from === $source) {
                    $this->writeBrowserScript($to, $script);
                } else {
                    $hash = hash_file('sha256', $from);
                    if ($hash === false || $hash !== hash_file('sha256', $to)) {
                        throw new Exception("Incomplete copy of Punycode asset: $from");
                    }
                }
                if ($am->fileMode !== null) {
                    chmod($to, $am->fileMode);
                }
            }
            if ($afterCopy !== null) {
                call_user_func($afterCopy, $from, $to);
            }
        };

        // Preserve application publication policies, but isolate the temporary destination.
        $publisher = clone $am;
        $publisher->linkAssets = false;
        $publisher->fileMode = null;
        $publisher->hashCallback = static function () use ($name) {
            return $name;
        };
        $path = $am->basePath . DIRECTORY_SEPARATOR . $name;
        // A clone can inherit the manager's cached publication of the raw package.
        $sourcePath = $this->sourcePath;
        if ($publisher->getPublishedPath($sourcePath) !== $path) {
            $sourcePath .= DIRECTORY_SEPARATOR . '.';
        }
        list($published) = $publisher->publish($sourcePath, $options);
        if ($published !== $path) {
            throw new Exception("Unexpected Punycode publication path: $published");
        }
        FileHelper::createDirectory($path, $am->dirMode);
    }

    private function hashSelection(string $dir): string
    {
        // Directory callbacks may change previously copied files, so hash the completed tree.
        $entries = [];
        $iterator = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
            $path = $entry->getPathname();
            $relative = substr($path, strlen($dir) + 1);
            clearstatcache(true, $path);
            $content = null;
            if ($entry->isLink()) {
                $content = readlink($path);
            } elseif ($entry->isFile()) {
                $content = hash_file('sha256', $path);
            }
            $entries[$relative] = [$entry->getPerms(), $content];
        }
        ksort($entries);

        return hash('sha256', serialize($entries));
    }

    private function removeCopy(string $dir): void
    {
        // Only touch discarded copies. A callback may have made a directory read-only.
        if (is_link($dir)) {
            FileHelper::unlink($dir);
            return;
        }
        if (DIRECTORY_SEPARATOR === '/') {
            chmod($dir, 0700);
            $iterator = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
            foreach (new RecursiveIteratorIterator($iterator, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
                if (!$entry->isLink() && $entry->isDir()) {
                    chmod($entry->getPathname(), 0700);
                }
            }
        }
        FileHelper::removeDirectory($dir);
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
        if (is_link($dir) || is_dir($dir)) {
            // A custom hash may point at a legacy raw script or at a concurrent publisher's output.
            $script = $dir . '/punycode.js';
            $newScript = $tmp . '/punycode.js';
            if (!$replace && !is_link($dir) && !is_link($script)
                && is_file($script) === is_file($newScript)
                && (!is_file($script) || hash_file('sha256', $script) === hash_file('sha256', $newScript))
            ) {
                return;
            }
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
        if (is_link($old) || is_dir($old)) {
            $this->removeCopy($old);
        }
    }
}
