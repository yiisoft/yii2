<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use ArrayObject;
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

    public static function publishOptionsProvider(): array
    {
        return [
            'default' => [[], false],
            'linked' => [[], true],
            'only' => [['only' => ['*.js', 'license']], false],
            'except' => [['except' => ['README.md']], false],
            'single exclusion' => [['except' => 'README.md'], false],
            'linked selection' => [['files' => ['punycode.js', 'license']], true],
        ];
    }

    /**
     * @dataProvider publishOptionsProvider
     */
    public function testPublicationIsReusedAcrossRequests(array $options, bool $linkAssets): void
    {
        file_put_contents($this->source . '/license', 'license');
        file_put_contents($this->source . '/README.md', 'excluded');
        $config = [
            'basePath' => $this->manager->basePath,
            'baseUrl' => '/assets',
            'linkAssets' => $linkAssets,
        ];
        /** @var ArrayObject<int, string> $copies */
        $copies = new ArrayObject();
        if (isset($options['only']) || isset($options['except'])) {
            $config['afterCopy'] = static function ($from) use ($copies): void {
                $copies->append(basename($from));
            };
        }
        $first = new PunycodeAsset(['publishOptions' => $options]);
        $first->publish(new AssetManager($config));
        $path = $first->basePath . '/' . $first->js[0];
        $this->assertFalse(is_link($first->basePath));
        $this->assertSame($linkAssets, is_link($first->basePath . '/punycode.js'));
        $this->assertFalse(is_link($path));
        $script = file_get_contents($path);
        $this->assertStringContainsString('module.exports = {};', $script);
        $this->assertStringContainsString('window.punycode', $script);
        $this->assertSame('module.exports = {};', file_get_contents($this->source . '/punycode.js'));
        $this->assertFileDoesNotExist($this->source . '/' . $first->js[0]);
        $this->assertFileDoesNotExist($first->basePath . '/README.md');
        if ($options !== []) {
            $this->assertFileExists($first->basePath . '/license');
        }
        if (isset($config['afterCopy'])) {
            $this->assertContains('punycode.js', $copies);
            $copies->exchangeArray([]);
        }
        $mtime = time() + 60;
        touch($path, $mtime);

        // A fresh manager has no in-memory record of the first publication.
        $second = new PunycodeAsset(['publishOptions' => $options]);
        $second->publish(new AssetManager($config));
        clearstatcache(true, $path);
        $this->assertCount(0, $copies);
        $this->assertSame($first->baseUrl, $second->baseUrl);
        $this->assertSame($first->js, $second->js);
        $this->assertSame($mtime, filemtime($path));
    }

    public function testExcludedScriptReportsMissingAsset(): void
    {
        $bundle = new PunycodeAsset(['publishOptions' => ['only' => ['*.css']]]);
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('punycode.js');
        $bundle->publish($this->manager);
    }

    public function testLinkedScriptUsesConfiguredFileMode(): void
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            $this->markTestSkipped('Requires Unix file permissions.');
        }
        chmod($this->source . '/punycode.js', 0644);
        $this->manager->linkAssets = true;
        $this->manager->fileMode = 0600;
        $bundle = new PunycodeAsset();
        $bundle->publish($this->manager);
        $this->assertSame(0600, fileperms($bundle->basePath . '/' . $bundle->js[0]) & 0777);
        $this->assertSame(0644, fileperms($this->source . '/punycode.js') & 0777);
    }

    public function testForcedPublicationWrapsUpdatedScript(): void
    {
        $first = new PunycodeAsset();
        $first->publish($this->manager);
        file_put_contents($this->source . '/punycode.js', 'module.exports = {version: 2};');

        $updated = new PunycodeAsset(['publishOptions' => ['forceCopy' => true]]);
        $updated->publish(new AssetManager(['basePath' => $this->manager->basePath, 'baseUrl' => '/assets']));
        $script = file_get_contents($updated->basePath . '/' . $updated->js[0]);
        $this->assertStringContainsString('module.exports = {version: 2};', $script);
    }

    public function testExistingRawPublicationWithCustomHash(): void
    {
        $this->manager->hashCallback = static function (): string {
            return 'v2/punycode';
        };
        [$path] = $this->manager->publish($this->source);
        $bundle = new PunycodeAsset();
        $bundle->publish($this->manager);
        $bundle->publish($this->manager);
        $this->assertSame(['punycode.browser.js'], $bundle->js);
        $this->assertSame('/assets/v2/punycode', $bundle->baseUrl);
        $this->assertSame('module.exports = {};', file_get_contents($path . '/punycode.js'));
        $this->assertStringContainsString('window.punycode', file_get_contents($path . '/' . $bundle->js[0]));
    }

    public function testCustomScriptIsPreserved(): void
    {
        $bundle = new PunycodeAsset(['sourcePath' => null, 'js' => ['https://example.com/custom.js']]);
        $bundle->publish($this->manager);
        $this->assertSame(['https://example.com/custom.js'], $bundle->js);
        $this->assertNull($bundle->basePath);
    }
}
