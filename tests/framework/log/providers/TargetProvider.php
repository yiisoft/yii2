<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\log\providers;

use yii\log\Logger;

/**
 * Data provider for {@see \yiiunit\framework\log\TargetTest} test cases.
 */
final class TargetProvider
{
    /**
     * @return array<string, array{int}>
     */
    public static function levelConstantBitmaps(): array
    {
        return [
            'error' => [Logger::LEVEL_ERROR],
            'warning' => [Logger::LEVEL_WARNING],
            'info' => [Logger::LEVEL_INFO],
            'trace' => [Logger::LEVEL_TRACE],
            'profile' => [Logger::LEVEL_PROFILE],
            'profile begin' => [Logger::LEVEL_PROFILE_BEGIN],
            'profile end' => [Logger::LEVEL_PROFILE_END],
            'profile begin and end' => [Logger::LEVEL_PROFILE_BEGIN | Logger::LEVEL_PROFILE_END],
            'error and profile begin' => [Logger::LEVEL_ERROR | Logger::LEVEL_PROFILE_BEGIN],
            'all level constants' => [
                Logger::LEVEL_ERROR | Logger::LEVEL_WARNING | Logger::LEVEL_INFO | Logger::LEVEL_TRACE
                | Logger::LEVEL_PROFILE | Logger::LEVEL_PROFILE_BEGIN | Logger::LEVEL_PROFILE_END,
            ],
            'all levels' => [0],
        ];
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function numericStringLevels(): array
    {
        return [
            'error and warning' => ['3', Logger::LEVEL_ERROR | Logger::LEVEL_WARNING],
            'profile begin' => ['80', Logger::LEVEL_PROFILE_BEGIN],
            'all levels' => ['0', 0],
        ];
    }

    /**
     * @return array<string, array{int|string, string}>
     */
    public static function bitmapsWithUnknownBits(): array
    {
        return [
            'bit above profile' => [Logger::LEVEL_ERROR | 0x80, 'Incorrect 129 value'],
            'all bits of a byte' => [0xFF, 'Incorrect 255 value'],
            'all bits' => [-1, 'Incorrect -1 value'],
            'profile begin bit without profile' => [0x1F, 'Incorrect 31 value'],
            'profile end bit without profile' => [Logger::LEVEL_ERROR | 0x20, 'Incorrect 33 value'],
            'numeric string' => ['255', 'Incorrect 255 value'],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function nonIntegerLevels(): array
    {
        return [
            'null' => [null, 'Incorrect null value'],
            'false' => [false, 'Incorrect false value'],
            'true' => [true, 'Incorrect true value'],
            'empty string' => ['', "Incorrect '' value"],
            'level name' => ['error', "Incorrect 'error' value"],
            'negative numeric string' => ['-1', "Incorrect '-1' value"],
            'float' => [3.0, 'Incorrect 3.0 value'],
            'object' => [(object) ['password' => 'secret'], 'Incorrect stdClass value'],
        ];
    }
}
