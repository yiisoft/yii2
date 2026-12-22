<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\rest;

use yii\base\Arrayable;

/**
 * Stub {@see Arrayable} whose array form is the fields and expansions it was asked for, for Serializer tests.
 */
class RequestedFieldsArrayableStub implements Arrayable
{
    public function fields()
    {
        return [];
    }

    public function extraFields()
    {
        return [];
    }

    public function toArray(array $fields = [], array $expand = [], $recursive = true)
    {
        return [
            'fields' => $fields,
            'expand' => $expand,
        ];
    }
}
