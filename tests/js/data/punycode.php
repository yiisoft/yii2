<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

use yii\console\Application;
use yii\console\controllers\AssetController;
use yii\helpers\FileHelper;
use yii\validators\PunycodeAsset;
use yii\web\AssetBundle;
use yii\web\AssetManager;

require __DIR__ . '/../../../framework/Yii.php';

$bower = __DIR__ . '/../../../vendor/bower-asset';
$dir = sys_get_temp_dir() . '/yii-punycode-' . bin2hex(random_bytes(8));
FileHelper::createDirectory($dir);
try {
    if (($argv[1] ?? null) === 'combined') {
        $app = new Application([
            'id' => 'punycode-test',
            'basePath' => $dir,
            'runtimePath' => $dir,
            'aliases' => ['@bower' => $bower],
        ]);
        $controller = new class('asset', $app) extends AssetController {
            public function stdout($string): int
            {
                // Reserve stdout for the generated JavaScript.
                return 0;
            }
        };
        $controller->actionCompress(__DIR__ . '/punycode-assets.php', $dir . '/bundles.php');
        $bundles = require $dir . '/bundles.php';
        readfile($dir . '/' . $bundles[AssetBundle::class]['js'][0]);
    } else {
        Yii::setAlias('@bower', $bower);
        Yii::setAlias('@runtime', $dir);
        $manager = new AssetManager(['basePath' => $dir, 'baseUrl' => '/assets']);
        $bundle = $manager->getBundle(PunycodeAsset::class);
        readfile($bundle->basePath . '/' . $bundle->js[0]);
    }
} finally {
    FileHelper::removeDirectory($dir);
}
