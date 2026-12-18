<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\base;

use yii\base\Model;

/**
 * Model with public typed properties, one of them not initialized.
 *
 * Relies on the trait as used by {@see Model}, so that {@see Model::fields()} lists uninitialized typed properties.
 */
class ArrayableTypedPropertiesStub extends Model
{
    public int $id;
    public ?string $name = null;
    public string $title = 'title';
}
