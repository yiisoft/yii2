<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\ar;

/**
 * Item whose `calculatedValue` extra field comes from a getter that divides by zero.
 *
 * @see https://github.com/yiisoft/yii2/issues/21185
 *
 * @property-read float $calculatedValue
 */
class ItemWithCalculatedValue extends Item
{
    public function extraFields()
    {
        return ['calculatedValue'];
    }

    public function getCalculatedValue(): float
    {
        // `intdiv()` raises `DivisionByZeroError` on every supported PHP version; the `/` operator does since PHP 8.0.
        return (float) intdiv(1, 0);
    }
}
