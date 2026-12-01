<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\base\stub\actions\post;

use yii\base\Action;

/**
 * Abstract action at a convention path, used for testing that {@see \yii\base\Module} does not dispatch classes that
 * cannot be instantiated.
 *
 * @author Wilmer Arambula <terabytesoftw@gmail.com>
 * @since 22.0
 */
abstract class BaseAction extends Action
{
}
