<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\ar;

/**
 * Active record mapped to a table that does not exist, so that every query for it fails.
 */
class ToArrayMissingTableModel extends ActiveRecord
{
    public static function tableName()
    {
        return 'to_array_missing_table';
    }
}
