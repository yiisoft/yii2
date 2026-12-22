<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use yii\base\Model;

/**
 * Model with three attributes, serialized through {@see \yii\base\Arrayable::toArray()}.
 */
final class OrderModel extends Model
{
    /**
     * @var int|null Order ID.
     */
    public $id;
    /**
     * @var string|null Order reference.
     */
    public $reference;
    /**
     * @var float|null Order total.
     */
    public $total;
}
