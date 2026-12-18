<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\widgets;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use yii\helpers\FileHelper;
use yii\web\AssetManager;
use yii\widgets\PjaxAsset;
use yiiunit\data\widgets\PjaxForkAsset;
use yiiunit\TestCase;

/**
 * Unit tests for {@see PjaxAsset} publishing the `@npm/yii2-pjax` package or another source directory.
 */
#[Group('widgets')]
final class PjaxAssetTest extends TestCase
{
    private const SOURCE_FILES = [
        'yii2-pjax/jquery.pjax.js',
        'yii2-pjax/README.md',
        'yii2-pjax/script/server',
        'pjax-copy/jquery.pjax.js',
        'pjax-copy/README.md',
        'pjax-fork/my.pjax.js',
        'pjax-fork/pjax.css',
    ];

    private string $_dir = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->_dir = sys_get_temp_dir() . '/yii-pjax-' . bin2hex(random_bytes(8));

        $this->mockWebApplication(
            [
                'runtimePath' => "{$this->_dir}/runtime",
                'aliases' => ['@npm' => "{$this->_dir}/npm"],
            ],
        );

        foreach (self::SOURCE_FILES as $file) {
            $path = "{$this->_dir}/npm/{$file}";

            FileHelper::createDirectory(dirname($path));

            file_put_contents($path, $file);
        }

        FileHelper::createDirectory($this->_dir . '/assets');
    }

    protected function tearDown(): void
    {
        FileHelper::removeDirectory($this->_dir);

        parent::tearDown();
    }

    private function createManager(array $config = []): AssetManager
    {
        return new AssetManager(
            array_merge(
                [
                    'basePath' => $this->_dir . '/assets',
                    'baseUrl' => '/assets',
                ],
                $config,
            ),
        );
    }

    /**
     * @return string[] relative paths of all files in a published directory, sorted
     */
    private function listFiles(string $dir): array
    {
        $files = [];

        foreach (FileHelper::findFiles($dir) as $file) {
            $files[] = str_replace('\\', '/', substr($file, strlen($dir) + 1));
        }

        sort($files);

        return $files;
    }

    #[DataProvider('linkAssetsProvider')]
    public function testPublishesOnlyItsScript(bool $linkAssets): void
    {
        $bundle = new PjaxAsset();

        $bundle->publish($this->createManager(['linkAssets' => $linkAssets]));

        self::assertSame(
            ['jquery.pjax.js'],
            $this->listFiles($bundle->basePath),
            'Only the script must be published.',
        );
        self::assertSame(
            'yii2-pjax/jquery.pjax.js',
            file_get_contents($bundle->basePath . '/jquery.pjax.js'),
            'Published script must come from the default package.',
        );
    }

    public static function linkAssetsProvider(): array
    {
        return [
            'copy' => [false],
            'symlink' => [true],
        ];
    }

    #[DataProvider('onlyScriptProvider')]
    public function testKeepsDefaultFilesWhileScriptIsTheOnlyAsset(array $config): void
    {
        $bundle = $this->createManager(['bundles' => [PjaxAsset::class => $config]])->getBundle(PjaxAsset::class);

        self::assertSame(
            ['jquery.pjax.js'],
            $this->listFiles($bundle->basePath),
            'Only the script must be published.',
        );
    }

    public static function onlyScriptProvider(): array
    {
        return [
            'script with options' => [
                ['js' => [['jquery.pjax.js', 'defer' => true]]],
            ],
            'empty filters' => [
                [
                    'publishOptions' => [
                        'files' => ['jquery.pjax.js'],
                        'only' => [],
                        'except' => [],
                        'filter' => null,
                    ],
                ],
            ],
            'CDN only' => [
                ['js' => ['https://cdn.example.com/jquery.pjax.js']],
            ],
            'CDN script' => [
                ['js' => ['jquery.pjax.js', 'https://cdn.example.com/app.js']],
            ],
            'CDN stylesheet' => [
                ['css' => ['https://cdn.example.com/site.css']],
            ],
            'another source with the same script' => [
                ['sourcePath' => '@npm/pjax-copy'],
            ],
        ];
    }

    #[DataProvider('otherSourceProvider')]
    public function testPublishesWholeDirectoryOfOtherSource(string $name, array $config): void
    {
        $bundle = $this->createManager(['bundles' => [$name => $config]])->getBundle($name);

        self::assertSame(
            ['my.pjax.js', 'pjax.css'],
            $this->listFiles($bundle->basePath),
            'Every file of the replacement source must be published.',
        );
    }

    public static function otherSourceProvider(): array
    {
        return [
            'configured source' => [
                PjaxAsset::class,
                [
                    'sourcePath' => '@npm/pjax-fork',
                    'js' => ['my.pjax.js'],
                ],
            ],
            'subclass' => [PjaxForkAsset::class, []],
        ];
    }

    #[DataProvider('filterOptionsProvider')]
    public function testFilterOptionsReplaceDefaultFiles(array $options, array $expected): void
    {
        $bundle = new PjaxAsset();

        $bundle->publishOptions = array_merge($bundle->publishOptions, $options);

        $bundle->publish($this->createManager());

        self::assertSame(
            $expected,
            $this->listFiles($bundle->basePath),
            'Published files must follow the filter.',
        );
    }

    public static function filterOptionsProvider(): array
    {
        return [
            'only' => [
                ['only' => ['*.md']],
                ['README.md'],
            ],
            'except' => [
                ['except' => ['/script/']],
                ['README.md', 'jquery.pjax.js'],
            ],
            'filter' => [
                [
                    'filter' => static fn (string $path): bool => basename($path) !== 'README.md',
                ],
                ['jquery.pjax.js', 'script/server'],
            ],
        ];
    }

    #[DataProvider('configuredPublishOptionsProvider')]
    public function testKeepsConfiguredPublishOptions(array $config, array $expected): void
    {
        $bundle = $this->createManager(['bundles' => [PjaxAsset::class => $config]])->getBundle(PjaxAsset::class);

        self::assertSame(
            $expected,
            $this->listFiles($bundle->basePath),
            'Configured options must select the files.',
        );
    }

    public static function configuredPublishOptionsProvider(): array
    {
        return [
            'whole directory' => [
                ['publishOptions' => []],
                [
                    'README.md',
                    'jquery.pjax.js',
                    'script/server',
                ],
            ],
            'filter' => [
                ['publishOptions' => ['only' => ['*.md']]],
                ['README.md'],
            ],
            'file list' => [
                [
                    'publishOptions' => [
                        'files' => [
                            'jquery.pjax.js',
                            'README.md',
                        ],
                    ],
                ],
                ['README.md', 'jquery.pjax.js'],
            ],
            'file list of another source' => [
                [
                    'sourcePath' => '@npm/pjax-fork',
                    'js' => ['my.pjax.js'],
                    'publishOptions' => ['files' => ['my.pjax.js']],
                ],
                ['my.pjax.js'],
            ],
        ];
    }

    #[DataProvider('withoutSourcePathProvider')]
    public function testSkipsPublishingWithoutSourcePath(array $config): void
    {
        $bundle = new PjaxAsset($config);

        $expected = [
            $bundle->basePath,
            $bundle->baseUrl,
            $bundle->js,
        ];

        $bundle->publish($this->createManager());

        self::assertSame(
            $expected,
            [
                $bundle->basePath,
                $bundle->baseUrl,
                $bundle->js,
            ],
            'Bundle must stay unchanged.',
        );
        self::assertSame(
            [],
            FileHelper::findDirectories("{$this->_dir}/assets"),
            'Nothing must be published.',
        );
    }

    public static function withoutSourcePathProvider(): array
    {
        return [
            'CDN' => [
                [
                    'sourcePath' => null,
                    'js' => ['https://example.com/jquery.pjax.js'],
                ],
            ],
            'pre-published' => [
                [
                    'sourcePath' => null,
                    'basePath' => '@webroot/pjax',
                    'baseUrl' => '@web/pjax',
                ],
            ],
        ];
    }
}
