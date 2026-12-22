<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\helpers\providers;

use stdClass;
use yii\web\JsExpression;

use function str_repeat;

/**
 * Data provider for {@see \yiiunit\framework\helpers\JsonTest} test cases.
 */
final class JsonProvider
{
    /**
     * @return array<string, array{mixed, string}>
     */
    public static function nestedData(): array
    {
        $object = new stdClass();
        $object->id = 3;

        return [
            'expression 64 levels deep' => [
                self::nested(new JsExpression('run()'), 64),
                str_repeat('{"a":', 64) . 'run()' . str_repeat('}', 64),
            ],
            'empty arrays at every level' => [
                [
                    'a' => [],
                    'b' => [
                        [],
                        ['c' => []],
                    ],
                ],
                '{"a":[],"b":[[],{"c":[]}]}',
            ],
            'expression three levels deep' => [
                [
                    'a' => [
                        'b' => [
                            'c' => new JsExpression('run()'),
                            'd' => 1,
                        ],
                    ],
                ],
                '{"a":{"b":{"c":run(),"d":1}}}',
            ],
            'list of rows of scalar values' => [
                [
                    [
                        'id' => 1,
                        'name' => 'a',
                        'paid' => true,
                    ],
                    [
                        'id' => 2,
                        'name' => null,
                        'paid' => false,
                    ],
                ],
                '[{"id":1,"name":"a","paid":true},{"id":2,"name":null,"paid":false}]',
            ],
            'object after unchanged sibling arrays' => [
                [
                    'first' => [
                        1,
                        2,
                    ],
                    'second' => ['x' => 'y'],
                    'third' => [$object],
                ],
                '{"first":[1,2],"second":{"x":"y"},"third":[{"id":3}]}',
            ],
            'generator that converts to an equal array' => [
                [
                    'plain' => ['id' => 3],
                    'generator' => (static fn () => yield 'id' => 3)(),
                ],
                '{"plain":{"id":3},"generator":{"id":3}}',
            ],
            'object three levels deep' => [
                [
                    'a' => [
                        'b' => [
                            'c' => $object,
                            'd' => [
                                1.5,
                                'x',
                            ],
                        ],
                    ],
                ],
                '{"a":{"b":{"c":{"id":3},"d":[1.5,"x"]}}}',
            ],
            'same array used twice' => [
                [
                    'first' => $shared = ['object' => $object],
                    'second' => $shared,
                ],
                '{"first":{"object":{"id":3}},"second":{"object":{"id":3}}}',
            ],
        ];
    }

    /**
     * @param mixed $value Value to wrap.
     * @param int $depth Number of arrays around the value.
     *
     * @return mixed Value inside `$depth` arrays, each under the key `a`.
     */
    private static function nested($value, int $depth)
    {
        for ($i = 0; $i < $depth; $i++) {
            $value = ['a' => $value];
        }

        return $value;
    }
}
