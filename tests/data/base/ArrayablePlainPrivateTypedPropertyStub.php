<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\base;

/**
 * Plain class without magic methods that exports a private typed property which is not initialized and which the trait,
 * used by its parent class, cannot access.
 */
class ArrayablePlainPrivateTypedPropertyStub extends ArrayablePlainTypedPropertiesStub
{
    private int $secret;

    public function fields()
    {
        return ['secret'];
    }
}
