<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use yii\rest\Serializer;

/**
 * Serializer that only changes a property, as an application subclass that configures the envelope does.
 */
final class ConfiguredSerializer extends Serializer
{
    /**
     * {@inheritdoc}
     */
    public $collectionEnvelope = 'items';
}
