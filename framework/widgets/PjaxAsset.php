<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\widgets;

use Yii;
use yii\web\AssetBundle;

/**
 * This asset bundle provides the javascript files required by [[Pjax]] widget.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class PjaxAsset extends AssetBundle
{
    public $sourcePath = '@bower/yii2-pjax';
    public $publishOptions = [
        'files' => ['jquery.pjax.js'],
    ];
    public $js = [
        'jquery.pjax.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
    ];

    /**
     * {@inheritdoc}
     *
     * The default "files" publish option publishes only `jquery.pjax.js` from the `@bower/yii2-pjax` package.
     * A "files" option that lists only `jquery.pjax.js` is ignored when [[sourcePath]] points to another directory,
     * or when [[publishOptions]] also contain "only", "except" or "filter": the directory is then published with
     * the remaining options.
     */
    public function publish($am)
    {
        $options = $this->publishOptions;

        if (
            $this->sourcePath !== null
            && !isset($this->basePath, $this->baseUrl)
            && ($options['files'] ?? null) === ['jquery.pjax.js']
            && (
                $this->sourcePath !== Yii::getAlias('@bower/yii2-pjax', false)
                || array_intersect(['only', 'except', 'filter'], array_keys($options)) !== []
            )
        ) {
            unset($options['files']);
            [$this->basePath, $this->baseUrl] = $am->publish($this->sourcePath, $options);
        }

        parent::publish($am);
    }
}
