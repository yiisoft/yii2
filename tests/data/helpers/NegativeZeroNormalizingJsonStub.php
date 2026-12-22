<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\data\helpers;

use yii\helpers\Json;

use function is_array;

/**
 * Stub for a {@see Json} subclass that replaces a negative zero stored under `zero` with a positive one.
 *
 * PHP compares both zeros as identical, so the processed array equals the original one although it encodes differently.
 */
final class NegativeZeroNormalizingJsonStub extends Json
{
    protected static function processData($data, &$expressions, $expPrefix)
    {
        $result = parent::processData($data, $expressions, $expPrefix);

        if (is_array($result) && ($result['zero'] ?? null) === 0.0) {
            $result['zero'] = 0.0;
        }

        return $result;
    }
}
