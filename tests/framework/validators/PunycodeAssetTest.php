<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use yii\helpers\FileHelper;
use yii\validators\PunycodeAsset;
use yii\web\AssetManager;
use yiiunit\TestCase;

/**
 * @group validators
 */
class PunycodeAssetTest extends TestCase
{
    public function testPublish(): void
    {
        $dir = sys_get_temp_dir() . '/yii-punycode-' . bin2hex(random_bytes(8));
        $this->mockWebApplication(['runtimePath' => $dir, 'aliases' => ['@bower' => $dir . '/bower']]);
        FileHelper::createDirectory($dir . '/bower/punycode');
        try {
            $manager = new AssetManager(['basePath' => $dir, 'baseUrl' => '/assets']);
            $bundle = new PunycodeAsset();
            $source = 'module.exports = {};';
            file_put_contents($bundle->sourcePath . '/punycode.js', $source);
            $bundle->publish($manager);
            $script = file_get_contents($bundle->basePath . '/punycode.js');
            $this->assertStringContainsString($source, $script);
            $this->assertStringContainsString('window.punycode', $script);

            $second = new PunycodeAsset();
            $second->publish($manager);
            $this->assertSame($bundle->baseUrl, $second->baseUrl);

            file_put_contents($bundle->sourcePath . '/punycode.js', 'module.exports = {version: 2};');
            $updated = new PunycodeAsset();
            $updated->publish($manager);
            $this->assertNotSame($bundle->baseUrl, $updated->baseUrl);
        } finally {
            FileHelper::removeDirectory($dir);
        }
    }

    public function testCustomScriptIsPreserved(): void
    {
        $this->mockWebApplication();
        $bundle = new PunycodeAsset(['sourcePath' => null, 'js' => ['https://example.com/custom.js']]);
        $bundle->publish(new AssetManager(['basePath' => '@runtime', 'baseUrl' => '/assets']));
        $this->assertSame(['https://example.com/custom.js'], $bundle->js);
        $this->assertNull($bundle->basePath);
    }
}
