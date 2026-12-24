<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\widgets;

use yii\widgets\PjaxAsset;

/**
 * Reuses {@see PjaxAsset} for an application copy of the pjax package with its own source directory and script.
 */
class PjaxForkAsset extends PjaxAsset
{
    public $sourcePath = '@bower/pjax-fork';
    public $js = [
        'my.pjax.js',
    ];
}
