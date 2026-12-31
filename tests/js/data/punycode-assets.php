<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

use yii\console\controllers\AssetController;
use yii\validators\PunycodeAsset;
use yii\validators\ValidationAsset;
use yii\web\AssetBundle;

return [
    'assetManager' => ['basePath' => '@runtime', 'baseUrl' => '/assets'],
    'bundles' => [PunycodeAsset::class, ValidationAsset::class],
    'targets' => [
        AssetBundle::class => [
            'basePath' => '@runtime',
            'baseUrl' => '/assets',
            'js' => 'validation-{hash}.js',
        ],
    ],
    'jsCompressor' => static function (AssetController $controller, $files, $output): void {
        $controller->combineJsFiles($files, $output);
    },
];
