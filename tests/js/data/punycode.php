<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

use yii\helpers\FileHelper;
use yii\validators\PunycodeAsset;
use yii\web\AssetManager;

require __DIR__ . '/../../../framework/Yii.php';

Yii::setAlias('@bower', __DIR__ . '/../../../vendor/bower-asset');
$dir = sys_get_temp_dir() . '/yii-punycode-' . bin2hex(random_bytes(8));
Yii::setAlias('@runtime', $dir);
FileHelper::createDirectory($dir);
try {
    $manager = new AssetManager(['basePath' => $dir, 'baseUrl' => '/assets']);
    $bundle = $manager->getBundle(PunycodeAsset::class);
    readfile($bundle->basePath . '/' . $bundle->js[0]);
} finally {
    FileHelper::removeDirectory($dir);
}
