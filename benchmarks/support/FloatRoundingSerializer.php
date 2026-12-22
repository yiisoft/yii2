<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use yii\rest\Serializer;

use function is_float;
use function round;

/**
 * Serializer that rounds every float to two decimals, as an application subclass that converts scalar values does.
 */
final class FloatRoundingSerializer extends Serializer
{
    /**
     * {@inheritdoc}
     */
    public function serialize($data)
    {
        return is_float($data) ? round($data, 2) : parent::serialize($data);
    }
}
