<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\base;

use yii\base\Arrayable;
use yii\base\ArrayableTrait;

/**
 * Plain class without magic methods that uses {@see ArrayableTrait} and exports a typed property which is not
 * initialized.
 */
class ArrayablePlainTypedPropertiesStub implements Arrayable
{
    use ArrayableTrait;

    public int $id;
    public string $title = 'title';

    public function fields()
    {
        return ['id', 'title'];
    }
}
