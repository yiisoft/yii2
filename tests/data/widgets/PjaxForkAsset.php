<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\widgets;

use yii\widgets\PjaxAsset;

/**
 * Reuses {@see PjaxAsset} for an application copy of the pjax package with its own source directory and script.
 */
final class PjaxForkAsset extends PjaxAsset
{
    public $sourcePath = '@npm/pjax-fork';
    public $js = [
        'my.pjax.js',
    ];
}
