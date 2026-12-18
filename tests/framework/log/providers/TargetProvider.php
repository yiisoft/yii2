<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\log\providers;

use RuntimeException;
use yii\helpers\VarDumper;
use yii\log\Logger;

/**
 * Data provider for log target test cases.
 *
 * @author Wilmer Arambula <terabytesoftw@gmail.com>
 * @since 22.0
 *
 * @phpstan-import-type LogMessage from Logger
 */
final class TargetProvider
{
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
     * @return list<array{array<string, int|list<string>>, list<string>}>
     */
    public static function filters(): array
    {
        return [
            [[], ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I']],

            [['levels' => 0], ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I']],
            [
                ['levels' => Logger::LEVEL_INFO | Logger::LEVEL_WARNING | Logger::LEVEL_ERROR | Logger::LEVEL_TRACE],
                ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'],
            ],
            [['levels' => ['error']], ['B', 'G', 'H', 'I']],
            [['levels' => Logger::LEVEL_ERROR], ['B', 'G', 'H', 'I']],
            [['levels' => ['error', 'warning']], ['B', 'C', 'G', 'H', 'I']],
            [['levels' => Logger::LEVEL_ERROR | Logger::LEVEL_WARNING], ['B', 'C', 'G', 'H', 'I']],

            [['categories' => ['application']], ['A', 'B', 'C', 'D', 'E']],
            [['categories' => ['application*']], ['A', 'B', 'C', 'D', 'E', 'F']],
            [['categories' => ['application.*']], ['F']],
            [['categories' => ['application.components']], []],
            [['categories' => ['application.components.Test']], ['F']],
            [['categories' => ['application.components.*']], ['F']],
            [['categories' => ['application.*', 'yii.db.*']], ['F', 'G', 'H']],
            [
                ['categories' => ['application.*', 'yii.db.*'], 'except' => ['yii.db.Command.*', 'yii\db\*']],
                ['F', 'G'],
            ],
            [['except' => ['yii\db\*']], ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']],
            [['categories' => ['yii*'], 'except' => ['yii\db\*']], ['G', 'H']],

            [['categories' => ['application', 'yii.db.*'], 'levels' => Logger::LEVEL_ERROR], ['B', 'G', 'H']],
            [['categories' => ['application'], 'levels' => Logger::LEVEL_ERROR], ['B']],
            [['categories' => ['application'], 'levels' => Logger::LEVEL_ERROR | Logger::LEVEL_WARNING], ['B', 'C']],
        ];
    }

    /**
     * @return array<string, array{LogMessage, bool, string}>
     */
    public static function formatMessage(): array
    {
        $exception = new RuntimeException('Failure');

        return [
            'complex message' => [
                [['key' => 'value'], Logger::LEVEL_INFO, 'application', 1_508_160_390.0, []],
                false,
                '2017-10-16 13:26:30 [info][application] ' . VarDumper::export(['key' => 'value']),
            ],
            'whole-second timestamp with microseconds' => [
                ['message', Logger::LEVEL_INFO, 'application', 1_508_160_390.0, []],
                true,
                '2017-10-16 13:26:30.000000 [info][application] message',
            ],
            'message trace' => [
                [
                    'message',
                    Logger::LEVEL_INFO,
                    'application',
                    1_508_160_390.0,
                    [['file' => 'index.php', 'line' => 42]],
                ],
                false,
                "2017-10-16 13:26:30 [info][application] message\n    in index.php:42",
            ],
            'throwable message' => [
                [$exception, Logger::LEVEL_ERROR, 'application', 1_508_160_390.0, []],
                false,
                '2017-10-16 13:26:30 [error][application] ' . (string) $exception,
            ],
            'timestamp with microseconds' => [
                ['message', Logger::LEVEL_INFO, 'application', 1_508_160_390.6083, []],
                true,
                '2017-10-16 13:26:30.608300 [info][application] message',
            ],
            'without microseconds' => [
                ['message', Logger::LEVEL_INFO, 'application', 1_508_160_390.6083, []],
                false,
                '2017-10-16 13:26:30 [info][application] message',
            ],
        ];
    }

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
}
