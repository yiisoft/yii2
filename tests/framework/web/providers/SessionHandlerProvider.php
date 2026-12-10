<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\web\providers;

/**
 * Data provider for {@see \yiiunit\framework\web\session\SessionTest} test cases.
 */
final class SessionHandlerProvider
{
    /**
     * @return array<string, array{mixed, int|false}>
     */
    public static function gcResult(): array
    {
        return [
            'no deleted sessions' => [
                0,
                0,
            ],
            'deleted sessions' => [
                5,
                5,
            ],
            'failure' => [
                false,
                false,
            ],
            'boolean success' => [
                true,
                1,
            ],
            'null' => [
                null,
                false,
            ],
            'numeric string' => [
                '5',
                false,
            ],
            'float' => [
                1.5,
                false,
            ],
            'array' => [
                [],
                false,
            ],
        ];
    }

    /**
     * @return array<string, array{mixed, string|false}>
     */
    public static function readResult(): array
    {
        return [
            'payload' => [
                'key|s:5:"value";',
                'key|s:5:"value";',
            ],
            'empty payload' => [
                '',
                '',
            ],
            'failure' => [
                false,
                false,
            ],
            'null' => [
                null,
                false,
            ],
            'boolean' => [
                true,
                false,
            ],
            'integer' => [
                0,
                false,
            ],
            'float' => [
                1.5,
                false,
            ],
            'array' => [
                [],
                false,
            ],
        ];
    }
}
