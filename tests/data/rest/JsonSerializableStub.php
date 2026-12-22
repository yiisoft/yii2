<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\rest;

use JsonSerializable;
use ReturnTypeWillChange;

/**
 * Stub {@see JsonSerializable} that returns the value it was created with, for Serializer tests.
 */
class JsonSerializableStub implements JsonSerializable
{
    private $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    #[ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return $this->data;
    }
}
