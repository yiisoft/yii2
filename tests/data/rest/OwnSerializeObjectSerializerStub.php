<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\rest;

use yii\rest\Serializer;

/**
 * Stub {@see Serializer} that declares a `serializeObject()` method of its own and counts its calls, for tests of
 * subclasses whose method names match private methods of the serializer.
 */
class OwnSerializeObjectSerializerStub extends Serializer
{
    /**
     * @var int number of calls to [[serializeObject()]].
     */
    public $calls = 0;

    public function serializeObject($data)
    {
        $this->calls++;

        return 'own';
    }
}
