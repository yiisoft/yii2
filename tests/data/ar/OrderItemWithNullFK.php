<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\ar;

/**
 * Class OrderItem.
 *
 * @property int $order_id
 * @property int $item_id
 * @property int $quantity
 * @property string $subtotal
 *
 * @property-read OrderItemWithNullFK[] $sameOrderAndItem
 */
class OrderItemWithNullFK extends ActiveRecord
{
    public static function tableName()
    {
        return 'order_item_with_null_fk';
    }

    /**
     * Rows with the same `order_id` and `item_id`.
     * @see https://github.com/yiisoft/yii2/issues/9251
     */
    public function getSameOrderAndItem()
    {
        return $this->hasMany(self::class, ['order_id' => 'order_id', 'item_id' => 'item_id']);
    }
}
