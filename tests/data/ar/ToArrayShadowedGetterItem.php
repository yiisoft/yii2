<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\ar;

/**
 * Item whose fields are failing getters that share their name with a declared property: a static one and one that the
 * test unsets.
 *
 * @see https://github.com/yiisoft/yii2/pull/21186#discussion_r4961724353
 */
class ToArrayShadowedGetterItem extends ActiveRecord
{
    /**
     * @var int|null static property that shares its name with the field exported by {@see getRatio()}.
     */
    public static $ratio;
    /**
     * @var int|null property that shares its name with the field exported by {@see getQuotient()}.
     */
    public $quotient;

    public static function tableName()
    {
        return 'item';
    }

    public function attributes()
    {
        return [];
    }

    public function fields()
    {
        return [];
    }

    public function extraFields()
    {
        return ['ratio', 'quotient'];
    }

    public function getRatio(): int
    {
        return intdiv(1, 0);
    }

    public function getQuotient(): int
    {
        return intdiv(1, 0);
    }
}
