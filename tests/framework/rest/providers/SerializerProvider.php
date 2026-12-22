<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\rest\providers;

/**
 * Data provider for {@see \yiiunit\framework\rest\SerializerTest} test cases.
 *
 * Provides representative input/output pairs for plain data, requested fields and collections.
 */
final class SerializerProvider
{
    /**
     * @return array<string, array{array<string, mixed>, bool, array<array-key, mixed>}>
     */
    public static function collection(): array
    {
        $links = [
            'self' => ['href' => 'http://localhost/index.php?r=items&page=2&per-page=1'],
            'first' => ['href' => 'http://localhost/index.php?r=items&page=1&per-page=1'],
            'last' => ['href' => 'http://localhost/index.php?r=items&page=3&per-page=1'],
            'prev' => ['href' => 'http://localhost/index.php?r=items&page=1&per-page=1'],
            'next' => ['href' => 'http://localhost/index.php?r=items&page=3&per-page=1'],
        ];
        $meta = [
            'totalCount' => 3,
            'pageCount' => 3,
            'currentPage' => 2,
            'perPage' => 1,
        ];

        return [
            'no envelope, no pagination' => [
                [],
                false,
                [
                    ['id' => 1],
                    ['id' => 2],
                    ['id' => 3],
                ],
            ],
            'no envelope, pagination' => [
                [],
                true,
                [['id' => 2]],
            ],
            'preserved keys, no pagination' => [
                ['preserveKeys' => true],
                false,
                [
                    'a' => ['id' => 1],
                    'b' => ['id' => 2],
                    'c' => ['id' => 3],
                ],
            ],
            'preserved keys, pagination' => [
                ['preserveKeys' => true],
                true,
                ['b' => ['id' => 2]],
            ],
            'envelope, no pagination' => [
                ['collectionEnvelope' => 'items'],
                false,
                [
                    'items' => [
                        ['id' => 1],
                        ['id' => 2],
                        ['id' => 3],
                    ],
                ],
            ],
            'envelope, pagination' => [
                ['collectionEnvelope' => 'items'],
                true,
                [
                    'items' => [['id' => 2]],
                    '_links' => $links,
                    '_meta' => $meta,
                ],
            ],
            'envelope, preserved keys, pagination' => [
                [
                    'collectionEnvelope' => 'items',
                    'preserveKeys' => true,
                ],
                true,
                [
                    'items' => ['b' => ['id' => 2]],
                    '_links' => $links,
                    '_meta' => $meta,
                ],
            ],
            'custom envelopes' => [
                [
                    'collectionEnvelope' => 'data',
                    'linksEnvelope' => 'links',
                    'metaEnvelope' => 'pages',
                ],
                true,
                [
                    'data' => [['id' => 2]],
                    'links' => $links,
                    'pages' => $meta,
                ],
            ],
            'links and meta envelopes without collection envelope' => [
                [
                    'linksEnvelope' => 'links',
                    'metaEnvelope' => 'pages',
                ],
                true,
                [['id' => 2]],
            ],
        ];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function plainData(): array
    {
        return [
            'null' => [null],
            'false' => [false],
            'true' => [true],
            'zero' => [0],
            'integer' => [42],
            'float' => [1.5],
            'float without fraction' => [2.0],
            'empty string' => [''],
            'numeric string' => ['42'],
            'string' => ['text'],
            'empty array' => [[]],
            'list of scalars' => [
                [
                    1,
                    1.0,
                    '1',
                    true,
                    false,
                    null,
                    '',
                ],
            ],
            'nested empty arrays' => [
                [
                    [],
                    'key' => [],
                    [[]],
                ],
            ],
            'string and integer keys' => [
                [
                    'b' => 1,
                    5 => 'five',
                    'a' => null,
                    0 => 'zero',
                    -3 => 'negative',
                    '' => 'empty key',
                ],
            ],
            'rows' => [
                [
                    'success' => true,
                    'data' => [
                        [
                            'id' => 1,
                            'name' => 'Bob',
                            'balance' => 10.5,
                            'deleted_at' => null,
                            'tags' => [
                                'a',
                                'b',
                            ],
                        ],
                        [
                            'id' => 2,
                            'name' => 'Tom',
                            'balance' => 0.0,
                            'deleted_at' => null,
                            'tags' => [],
                        ],
                    ],
                ],
            ],
            'deeply nested' => [
                [
                    'a' => [
                        'b' => [
                            'c' => [
                                'd' => [
                                    1,
                                    ['e' => 'f'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{array<string, string>, array<string, mixed>, list<string>, list<string>}>
     */
    public static function requestedFields(): array
    {
        return [
            'no parameters' => [
                [],
                [],
                [],
                [],
            ],
            'empty parameters' => [
                [],
                [
                    'fields' => '',
                    'expand' => '',
                ],
                [],
                [],
            ],
            'fields only' => [
                [],
                ['fields' => 'id,name'],
                ['id', 'name'],
                [],
            ],
            'expand only' => [
                [],
                ['expand' => 'profile'],
                [],
                ['profile'],
            ],
            'spaces and empty names' => [
                [],
                [
                    'fields' => 'id , name,,',
                    'expand' => ',a ,b',
                ],
                [
                    'id',
                    'name',
                ],
                [
                    'a',
                    'b',
                ],
            ],
            'not strings' => [
                [],
                [
                    'fields' => ['id'],
                    'expand' => ['profile'],
                ],
                [],
                [],
            ],
            'custom parameter names' => [
                [
                    'fieldsParam' => 'f',
                    'expandParam' => 'e',
                ],
                [
                    'f' => 'id',
                    'e' => 'profile',
                    'fields' => 'ignored',
                    'expand' => 'ignored',
                ],
                ['id'],
                ['profile'],
            ],
        ];
    }
}
