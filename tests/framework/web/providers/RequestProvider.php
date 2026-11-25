<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\web\providers;

/**
 * Data provider for {@see \yiiunit\framework\web\RequestTest} test cases.
 */
final class RequestProvider
{
    /**
     * Provides request methods with an `X-Http-Method-Override` header value and the expected resolved method.
     *
     * @phpstan-return array<string, array{string, string, string}>
     */
    public static function methodOverrideHeader(): array
    {
        return [
            'custom method overrides POST' => [
                'POST',
                'CUSTOM',
                'CUSTOM',
            ],
            'DELETE overrides POST' => [
                'POST',
                'DELETE',
                'DELETE',
            ],
            'GET does not downgrade POST' => [
                'POST',
                'GET',
                'POST',
            ],
            'GET does not downgrade PUT' => [
                'PUT',
                'GET',
                'PUT',
            ],
            'HEAD does not downgrade POST' => [
                'POST',
                'HEAD',
                'POST',
            ],
            'lowercase get does not downgrade POST' => [
                'POST',
                'get',
                'POST',
            ],
            'OPTIONS does not downgrade POST' => [
                'POST',
                'OPTIONS',
                'POST',
            ],
        ];
    }

    /**
     * Provides request methods with both a method parameter and an `X-Http-Method-Override` header value, and the
     * expected resolved method.
     *
     * @phpstan-return array<string, array{string, string, string, string}>
     */
    public static function rejectedMethodParamWithHeader(): array
    {
        return [
            'accepted parameter wins over header' => [
                'POST',
                'PUT',
                'DELETE',
                'PUT',
            ],
            'rejected GET parameter ignores DELETE header' => [
                'POST',
                'GET',
                'DELETE',
                'POST',
            ],
            'rejected HEAD parameter ignores PATCH header' => [
                'POST',
                'HEAD',
                'PATCH',
                'POST',
            ],
            'rejected lowercase get parameter ignores DELETE header' => [
                'POST',
                'get',
                'DELETE',
                'POST',
            ],
            'rejected OPTIONS parameter ignores GET header' => [
                'POST',
                'OPTIONS',
                'GET',
                'POST',
            ],
        ];
    }
}
