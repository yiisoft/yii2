<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\base;

use yii\base\Model;

/**
 * Model that exports a protected typed property which is not initialized.
 */
class ArrayableProtectedTypedPropertyStub extends Model
{
    protected int $id;

    public function fields()
    {
        return ['id'];
    }
}
