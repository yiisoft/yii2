<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\widgets;

use Yii;
use yii\helpers\Url;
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
     * The default "files" publish option publishes only `jquery.pjax.js`, which is all a bundle needs when that
     * script is its only local asset. A "files" option that lists only `jquery.pjax.js` is ignored when the bundle
     * registers any other local JS or CSS file, when it registers no local file and [[sourcePath]] is not the default
     * package, or when [[publishOptions]] also contain a non-empty "only", "except" or "filter": the directory is then
     * published with the remaining options.
     */
    public function publish($am)
    {
        $options = $this->publishOptions;

        if (
            $this->sourcePath !== null
            && !isset($this->basePath, $this->baseUrl)
            && ($options['files'] ?? null) === ['jquery.pjax.js']
        ) {
            $filters = array_intersect_key($options, ['only' => true, 'except' => true, 'filter' => true]);
            $localFiles = [];

            foreach (array_merge($this->js, $this->css) as $asset) {
                $file = is_array($asset) ? reset($asset) : $asset;

                // remote files are not published
                if (Url::isRelative($file)) {
                    $localFiles[$file] = true;
                }
            }

            // without local files, only the default package is known to need nothing but its script
            $useDefaultFiles = $localFiles === ['jquery.pjax.js' => true]
                || ($localFiles === [] && $this->sourcePath === Yii::getAlias('@bower/yii2-pjax', false));

            if ($useDefaultFiles && array_filter($filters) === []) {
                // empty filters select nothing, and "files" cannot be combined with them
                $options = array_diff_key($options, $filters);
            } else {
                unset($options['files']);
            }

            [$this->basePath, $this->baseUrl] = $am->publish($this->sourcePath, $options);
        }

        parent::publish($am);
    }
}
