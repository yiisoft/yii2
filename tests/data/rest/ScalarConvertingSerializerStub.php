<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\rest;

use yii\rest\Serializer;

use function gettype;
use function is_float;
use function number_format;

/**
 * Stub {@see Serializer} that converts `null` and floats and records the type of every value it receives, for tests
 * of subclasses that override `serialize()`.
 */
class ScalarConvertingSerializerStub extends Serializer
{
    /**
     * @var string[] the types of the values passed to [[serialize()]], in call order.
     */
    public $types = [];

    public function serialize($data)
    {
        $this->types[] = gettype($data);

        if ($data === null) {
            return 'n/a';
        }
        if (is_float($data)) {
            return number_format($data, 2, '.', '');
        }

        return parent::serialize($data);
    }
}
