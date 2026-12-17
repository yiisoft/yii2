<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use yii\base\InvalidConfigException;
use yii\helpers\FileHelper;
use yii\validators\PunycodeAsset;
use yii\web\AssetManager;
use yiiunit\TestCase;

/**
 * @group validators
 */
class PunycodeAssetTest extends TestCase
{
    /** @var string */
    private $dir;
    /** @var string */
    private $source;
    /** @var AssetManager */
    private $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/yii-punycode-' . bin2hex(random_bytes(8));
        $this->mockWebApplication([
            'runtimePath' => $this->dir . '/runtime',
            'aliases' => ['@bower' => $this->dir . '/bower'],
        ]);
        $this->source = $this->dir . '/bower/punycode';
        FileHelper::createDirectory($this->source);
        file_put_contents($this->source . '/punycode.js', 'module.exports = {};');
        FileHelper::createDirectory($this->dir . '/assets');
        $this->manager = new AssetManager(['basePath' => $this->dir . '/assets', 'baseUrl' => '/assets']);
    }

    protected function tearDown(): void
    {
        FileHelper::removeDirectory($this->dir);
        parent::tearDown();
    }

    public function testPublish(): void
    {
        $manager = $this->manager;
        $bundle = new PunycodeAsset();
        $bundle->publish($manager);
        $script = file_get_contents($bundle->basePath . '/punycode.js');
        $this->assertStringContainsString('module.exports = {};', $script);
        $this->assertStringContainsString('window.punycode', $script);
        $this->assertDirectoryDoesNotExist($this->dir . '/runtime/punycode');

        $second = new PunycodeAsset();
        $second->publish($manager);
        $this->assertSame($bundle->baseUrl, $second->baseUrl);

        file_put_contents($bundle->sourcePath . '/punycode.js', 'module.exports = {version: 2};');
        $updated = new PunycodeAsset();
        $updated->publish($manager);
        $this->assertNotSame($bundle->baseUrl, $updated->baseUrl);
    }

    public function testRuntimeFilesAreNeverPublished(): void
    {
        $bundle = new PunycodeAsset();
        $bundle->publish($this->manager);
        $script = file_get_contents($bundle->basePath . '/punycode.js');
        $stage = $this->dir . '/runtime/punycode/' . hash('sha256', $script);
        FileHelper::createDirectory($stage);
        file_put_contents($stage . '/punycode.js', 'untrusted');
        file_put_contents($stage . '/extra.js', 'unselected');

        $this->manager->forceCopy = true;
        $rebuilt = new PunycodeAsset();
        $rebuilt->publish($this->manager);
        $this->assertSame($script, file_get_contents($rebuilt->basePath . '/punycode.js'));
        $this->assertFileDoesNotExist($rebuilt->basePath . '/extra.js');
    }

    public static function publishOptionsProvider(): array
    {
        return [
            'files' => [['files' => ['punycode.js', 'LICENSE-MIT.txt']]],
            'only' => [['only' => ['*.js', 'LICENSE-MIT.txt']]],
            'except' => [['except' => ['README.md']]],
            'beforeCopy' => [['beforeCopy' => static function ($from) {
                return basename($from) !== 'README.md';
            }]],
        ];
    }

    /**
     * @dataProvider publishOptionsProvider
     */
    public function testSelectedFilesSurviveRuntimeCleanup(array $options): void
    {
        file_put_contents($this->source . '/LICENSE-MIT.txt', 'original');
        file_put_contents($this->source . '/README.md', 'excluded');

        $manager = $this->manager;
        $manager->linkAssets = true;
        $config = ['publishOptions' => $options];
        $bundle = new PunycodeAsset($config);
        $bundle->publish($manager);
        $this->assertTrue($manager->linkAssets);
        $this->assertFileDoesNotExist($bundle->basePath . '/README.md');

        file_put_contents($this->source . '/LICENSE-MIT.txt', 'updated');
        $updated = new PunycodeAsset($config);
        $updated->publish($manager);
        $this->assertNotSame($bundle->baseUrl, $updated->baseUrl);
        FileHelper::removeDirectory($this->dir . '/runtime');
        $this->assertStringContainsString('window.punycode', file_get_contents($bundle->basePath . '/punycode.js'));
        $this->assertSame('original', file_get_contents($bundle->basePath . '/LICENSE-MIT.txt'));
        $this->assertSame('updated', file_get_contents($updated->basePath . '/LICENSE-MIT.txt'));
        $this->assertSame('module.exports = {};', file_get_contents($this->source . '/punycode.js'));
    }

    public function testExcludedDirectoriesDoNotAffectPublication(): void
    {
        FileHelper::createDirectory($this->source . '/private');
        $manager = $this->manager;
        $calls = [];
        $beforeCopy = static function ($from) use (&$calls) {
            $calls[] = basename($from);
            return basename($from) !== 'private';
        };
        foreach ([
            ['except' => ['private/']],
            ['recursive' => false],
            ['beforeCopy' => $beforeCopy],
            ['files' => ['punycode.js']],
        ] as $options) {
            $config = ['publishOptions' => $options];
            $bundle = new PunycodeAsset($config);
            $bundle->publish($manager);
            file_put_contents($this->source . '/private/data.txt', random_bytes(8));
            $updated = new PunycodeAsset($config);
            if (DIRECTORY_SEPARATOR === '/') {
                chmod($this->source . '/private', 0000);
            }
            try {
                $updated->publish($manager);
            } finally {
                if (DIRECTORY_SEPARATOR === '/') {
                    chmod($this->source . '/private', 0755);
                }
            }
            $this->assertSame($bundle->baseUrl, $updated->baseUrl);
            $this->assertDirectoryDoesNotExist($updated->basePath . '/private');
            $this->assertStringContainsString('window.punycode', file_get_contents($updated->basePath . '/punycode.js'));
        }
        sort($calls);
        $this->assertSame(['private', 'private', 'punycode.js', 'punycode.js'], $calls);
    }

    public function testInvalidSelectionIsRejected(): void
    {
        $this->expectException(InvalidConfigException::class);
        $bundle = new PunycodeAsset(['publishOptions' => ['files' => ['../punycode/punycode.js']]]);
        $bundle->publish($this->manager);
    }

    public function testForcedCopyUsesUpdatedSelection(): void
    {
        file_put_contents($this->source . '/LICENSE-MIT.txt', 'original');
        $manager = $this->manager;
        $manager->linkAssets = true;
        $manager->forceCopy = true;
        $manager->beforeCopy = static function () {
            return true;
        };
        $bundle = new PunycodeAsset();
        $bundle->publish($manager);
        $this->assertFileExists($bundle->basePath . '/LICENSE-MIT.txt');
        $manager->beforeCopy = static function ($from) {
            return basename($from) !== 'LICENSE-MIT.txt';
        };
        $updated = new PunycodeAsset();
        $updated->publish($manager);
        $this->assertSame($bundle->baseUrl, $updated->baseUrl);
        $this->assertFileDoesNotExist($bundle->basePath . '/LICENSE-MIT.txt');
        $this->assertStringContainsString('window.punycode', file_get_contents($updated->basePath . '/punycode.js'));
    }

    public function testFailedPublicationCanBeRetried(): void
    {
        $manager = $this->manager;
        $manager->linkAssets = true;
        $config = ['publishOptions' => ['files' => ['punycode.js']]];
        $manager->afterCopy = static function ($from, $to) {
            file_put_contents($to, 'partial');
            throw new \RuntimeException('Interrupted');
        };
        try {
            (new PunycodeAsset($config))->publish($manager);
            $this->fail('Expected publication to be interrupted.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Interrupted', $e->getMessage());
        }
        $this->assertSame(['.', '..'], scandir($this->dir . '/assets'));

        $manager->afterCopy = null;
        $bundle = new PunycodeAsset($config);
        $bundle->publish($manager);
        $path = $bundle->basePath . '/punycode.js';
        $this->assertStringContainsString('window.punycode', file_get_contents($path));
    }

    public function testTruncatedScriptIsReplaced(): void
    {
        $manager = $this->manager;
        $manager->linkAssets = true;
        $bundle = new PunycodeAsset();
        $bundle->publish($manager);
        $path = $bundle->basePath . '/punycode.js';
        file_put_contents($path, 'partial');
        $retry = new PunycodeAsset();
        $retry->publish($manager);
        $this->assertSame($bundle->baseUrl, $retry->baseUrl);
        $this->assertStringContainsString('window.punycode', file_get_contents($path));
    }

    public function testLinkedDirectorySelectionIncludesDotfiles(): void
    {
        FileHelper::createDirectory($this->source . '/docs');
        file_put_contents($this->source . '/docs/.hidden', 'hidden');
        file_put_contents($this->source . '/docs/license', 'license');
        $manager = $this->manager;
        $manager->linkAssets = true;
        $config = ['publishOptions' => ['files' => ['punycode.js', 'docs']]];
        $bundle = new PunycodeAsset($config);
        $bundle->publish($manager);
        $this->assertSame('hidden', file_get_contents($bundle->basePath . '/docs/.hidden'));

        $manager->linkAssets = false;
        $filtered = new PunycodeAsset($config);
        $filtered->publish($manager);
        $this->assertFileDoesNotExist($filtered->basePath . '/docs/.hidden');
    }

    public function testCallbackPermissionsArePreserved(): void
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            $this->markTestSkipped('Requires Unix file permissions.');
        }
        file_put_contents($this->source . '/license', 'license');
        $manager = $this->manager;
        $manager->fileMode = 0644;
        $manager->afterCopy = static function ($from, $to) {
            if (basename($from) === 'license') {
                chmod($to, 0600);
            }
        };
        $bundle = new PunycodeAsset();
        $bundle->publish($manager);
        $this->assertSame(0600, fileperms($bundle->basePath . '/license') & 0777);
        $this->assertSame(0644, fileperms($bundle->basePath . '/punycode.js') & 0777);
    }

    public function testCustomScriptIsPreserved(): void
    {
        $bundle = new PunycodeAsset(['sourcePath' => null, 'js' => ['https://example.com/custom.js']]);
        $bundle->publish($this->manager);
        $this->assertSame(['https://example.com/custom.js'], $bundle->js);
        $this->assertNull($bundle->basePath);
    }
}
