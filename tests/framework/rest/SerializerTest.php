<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\rest;

use ArrayObject;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Yii;
use JsonSerializable;
use ReturnTypeWillChange;
use stdClass;
use yii\data\DataProviderInterface;
use yii\base\Model;
use yii\data\ArrayDataProvider;
use yii\rest\Serializer;
use yiiunit\data\rest\JsonSerializableStub;
use yiiunit\data\rest\OwnSerializeObjectSerializerStub;
use yiiunit\data\rest\RequestedFieldsArrayableStub;
use yiiunit\data\rest\ScalarConvertingSerializerStub;
use yiiunit\framework\rest\providers\SerializerProvider;
use yiiunit\TestCase;

/**
 * @group rest
 */
class SerializerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication([
            'components' => [
                'request' => [
                    'scriptUrl' => '/index.php',
                ],
            ],
        ], 'yii\web\Application');

        TestModel::$fields = ['field1', 'field2'];
        TestModel::$extraFields = [];
    }

    public function testSerializeModelErrors(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        $model->addError('field1', 'Test error');
        $model->addError('field2', 'Multiple error 1');
        $model->addError('field2', 'Multiple error 2');

        $this->assertEquals([
            [
                'field' => 'field1',
                'message' => 'Test error',
            ],
            [
                'field' => 'field2',
                'message' => 'Multiple error 1',
            ],
        ], $serializer->serialize($model));
    }

    public function testSerializeModelData(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        TestModel::$fields = ['field1'];
        TestModel::$extraFields = [];

        $this->assertSame([
            'field1' => 'test',
        ], $serializer->serialize($model));

        TestModel::$fields = ['field1'];
        TestModel::$extraFields = ['field2'];

        $this->assertSame([
            'field1' => 'test',
        ], $serializer->serialize($model));
    }

    public function testExpand(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        TestModel::$fields = ['field1', 'field2'];
        TestModel::$extraFields = ['extraField1'];

        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['expand' => 'extraField1']);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
            'extraField1' => 'testExtra',
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['expand' => 'extraField1,extraField2']);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
            'extraField1' => 'testExtra',
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['expand' => 'field1,extraField2']);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));
    }

    public function testNestedExpand(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();
        $model->extraField3 = new TestModel2();

        TestModel::$extraFields = ['extraField3'];
        TestModel2::$extraFields = ['extraField4'];

        Yii::$app->request->setQueryParams(['expand' => 'extraField3.extraField4']);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
            'extraField3' => [
                'field3' => 'test2',
                'field4' => 8,
                'extraField4' => 'testExtra2',
            ],
        ], $serializer->serialize($model));
    }

    public function testFields(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();
        $model->extraField3 = new TestModel2();

        TestModel::$extraFields = ['extraField3'];

        Yii::$app->request->setQueryParams([]);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['fields' => '*']);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(
            [
                'fields' => 'field1,extraField3.field3',
                'expand' => 'extraField3.extraField4'
            ]
        );
        $this->assertSame([
            'field1' => 'test',
            'extraField3' => [
                'field3' => 'test2',
                'extraField4' => 'testExtra2',
            ],
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(
            [
                'fields' => 'extraField3.*',
                'expand' => 'extraField3',
            ]
        );
        $this->assertSame([
            'extraField3' => [
                'field3' => 'test2',
                'field4' => 8,
            ],
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(
            [
                'fields' => 'extraField3.*',
                'expand' => 'extraField3.extraField4'
            ]
        );
        $this->assertSame([
            'extraField3' => [
                'field3' => 'test2',
                'field4' => 8,
                'extraField4' => 'testExtra2',
            ],
        ], $serializer->serialize($model));

        $model->extraField3 = [
            new TestModel2(),
            new TestModel2(),
        ];

        Yii::$app->request->setQueryParams(
            [
                'fields' => 'extraField3.*',
                'expand' => 'extraField3',
            ]
        );
        $this->assertSame([
            'extraField3' => [
                [
                    'field3' => 'test2',
                    'field4' => 8,
                ],
                [
                    'field3' => 'test2',
                    'field4' => 8,
                ],
            ],
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(
            [
                'fields' => '*,extraField3.*',
                'expand' => 'extraField3',
            ]
        );
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
            'extraField3' => [
                [
                    'field3' => 'test2',
                    'field4' => 8,
                ],
                [
                    'field3' => 'test2',
                    'field4' => 8,
                ],
            ],
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(
            [
                'fields' => 'extraField3.field3',
                'expand' => 'extraField3',
            ]
        );
        $this->assertSame([
            'extraField3' => [
                ['field3' => 'test2'],
                ['field3' => 'test2'],
            ],
        ], $serializer->serialize($model));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/12107
     */
    public function testExpandInvalidInput(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        Yii::$app->request->setQueryParams(['expand' => ['field1,extraField2']]);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['fields' => ['field1,extraField2']]);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));

        Yii::$app->request->setQueryParams(['fields' => ['field1,extraField2'], 'expand' => ['field1,extraField2']]);
        $this->assertSame([
            'field1' => 'test',
            'field2' => 2,
        ], $serializer->serialize($model));
    }

    public static function dataProviderSerializeDataProvider(): array
    {
        return [
            [
                new ArrayDataProvider([
                    'allModels' => [
                        ['id' => 1, 'username' => 'Bob'],
                        ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                    ],
                ]),
                [
                    ['id' => 1, 'username' => 'Bob'],
                    ['id' => 2, 'username' => 'Tom'],
                ],
            ],
            [
                new ArrayDataProvider([
                    'allModels' => [
                        ['id' => 1, 'username' => 'Bob'],
                        ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                        'pageSize' => 1,
                        'page' => 0,
                    ],
                ]),
                [
                    ['id' => 1, 'username' => 'Bob'],
                ],
            ],
            [
                new ArrayDataProvider([
                    'allModels' => [
                        ['id' => 1, 'username' => 'Bob'],
                        ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                        'pageSize' => 1,
                        'page' => 1,
                    ],
                ]),
                [
                    ['id' => 2, 'username' => 'Tom'],
                ],
            ],
            [
                new ArrayDataProvider([
                    'allModels' => [
                        'Bob' => ['id' => 1, 'username' => 'Bob'],
                        'Tom' => ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                        'pageSize' => 1,
                        'page' => 1,
                    ],
                ]),
                [
                    ['id' => 2, 'username' => 'Tom'],
                ],
            ],
            [
                new ArrayDataProvider([
                    'allModels' => [
                        ['id' => 1, 'username' => 'Bob'],
                        ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                        'pageSize' => 1,
                        'page' => 1,
                    ],
                ]),
                [
                    1 => ['id' => 2, 'username' => 'Tom'],
                ],
                true,
            ],
            [
                new ArrayDataProvider([
                    'allModels' => [
                        'Bob' => ['id' => 1, 'username' => 'Bob'],
                        'Tom' => ['id' => 2, 'username' => 'Tom'],
                    ],
                    'pagination' => [
                        'route' => '/',
                        'pageSize' => 1,
                        'page' => 1,
                    ],
                ]),
                [
                    'Tom' => ['id' => 2, 'username' => 'Tom'],
                ],
                true,
            ],
            /*[
                new ArrayDataProvider([
                    'allModels' => [
                        new \DateTime('2000-01-01'),
                    ],
                    'pagination' => [
                        'route' => '/',
                    ],
                ]),
                [
                    [
                        'date' => '2000-01-01 00:00:00.000000',
                        'timezone_type' => 3,
                        'timezone' => 'UTC',
                    ],
                ]
            ],*/
        ];
    }

    /**
     * @dataProvider dataProviderSerializeDataProvider
     *
     * @param DataProviderInterface $dataProvider
     */
    public function testSerializeDataProvider(ArrayDataProvider $dataProvider, array $expectedResult, bool $saveKeys = false): void
    {
        $serializer = new Serializer();
        $serializer->preserveKeys = $saveKeys;

        $this->assertEquals($expectedResult, $serializer->serialize($dataProvider));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/16334
     */
    public function testSerializeJsonSerializable(): void
    {
        $serializer = new Serializer();
        $model3 = new TestModel3();
        $model4 = new TestModel4();

        $this->assertEquals(['customField' => 'test3/test4'], $serializer->serialize($model3));
        $this->assertEquals(['customField2' => 'test5/test6'], $serializer->serialize($model4));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/16334
     */
    public function testSerializeArrayableWithJsonSerializableAttribute(): void
    {
        $serializer = new Serializer();
        $model = new TestModel5();

        $this->assertEquals(
            [
                'field7' => 'test7',
                'field8' => 'test8',
                'testModel3' => ['customField' => 'test3/test4'],
                'testModel4' => ['customField2' => 'test5/test6'],
                'testModelArray' => [['customField' => 'test3/test4'], ['customField2' => 'test5/test6']],
            ],
            $serializer->serialize($model)
        );
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/17886
     */
    public function testSerializeArray(): void
    {
        $serializer = new Serializer();
        $model1 = new TestModel();
        $model2 = new TestModel();
        $model3 = new TestModel();

        $this->assertSame([
            [
                'field1' => 'test',
                'field2' => 2,
            ],
            [
                'field1' => 'test',
                'field2' => 2,
            ],
            'testKey' => [
                'field1' => 'test',
                'field2' => 2,
            ],
        ], $serializer->serialize([$model1, $model2, 'testKey' => $model3]));
    }

    /**
     * @param mixed $data
     */
    #[DataProviderExternal(SerializerProvider::class, 'plainData')]
    public function testSerializePlainData($data): void
    {
        $serializer = new Serializer();

        self::assertSame(
            $data,
            $serializer->serialize($data),
            'Plain data must be returned unchanged.',
        );
    }

    public function testSerializeUnrecognizedTypes(): void
    {
        $serializer = new Serializer();

        $data = [
            'object' => new stdClass(),
            'traversable' => new ArrayObject([new TestModel()]),
            'closure' => function () {
                return 'result';
            },
            'resource' => fopen('php://memory', 'r'),
        ];

        foreach ($data as $value) {
            self::assertSame(
                $value,
                $serializer->serialize($value),
                'Unrecognized value must be returned as it is.',
            );
        }
        self::assertSame(
            $data,
            $serializer->serialize($data),
            'Array of unrecognized values must be returned unchanged.',
        );
        self::assertSame(
            ['nested' => [$data]],
            $serializer->serialize(['nested' => [$data]]),
            'Nested unrecognized values must be returned unchanged.',
        );
    }

    public function testSerializeNestedArrayWithMixedValues(): void
    {
        $serializer = new Serializer();
        $object = new stdClass();

        self::assertSame(
            [
                'success' => true,
                'total' => 1.5,
                'none' => null,
                'empty' => [],
                'model' => [
                    'field1' => 'test',
                    'field2' => 2,
                ],
                'list' => [
                    'first',
                    [
                        'field1' => 'test',
                        'field2' => 2,
                    ],
                    7 => ['customField2' => 'test5/test6'],
                    'nested' => [
                        'customField' => ['customField' => 'test3/test4'],
                        'object' => $object,
                        'id' => 10,
                    ],
                ],
                'provider' => [
                    ['id' => 1],
                    [
                        'field1' => 'test',
                        'field2' => 2,
                    ],
                ],
                'last' => 'value',
            ],
            $serializer->serialize(
                [
                    'success' => true,
                    'total' => 1.5,
                    'none' => null,
                    'empty' => [],
                    'model' => new TestModel(),
                    'list' => [
                        'first',
                        new TestModel(),
                        7 => new TestModel4(),
                        'nested' => [
                            'customField' => new TestModel3(),
                            'object' => $object,
                            'id' => 10,
                        ],
                    ],
                    'provider' => new ArrayDataProvider([
                        'allModels' => [
                            ['id' => 1],
                            new TestModel(),
                        ],
                        'pagination' => false,
                    ]),
                    'last' => 'value',
                ],
            ),
            'Each nested value must be serialized by its type, with its key.',
        );
    }

    public function testSerializeArrayWithReferencesDoesNotChangeSource(): void
    {
        $serializer = new Serializer();
        $testModel = new TestModel();

        $scalar = 'original';
        $model = $testModel;
        $nested = ['model' => $testModel];
        $source = [
            'scalar' => &$scalar,
            'model' => &$model,
            'nested' => &$nested,
        ];

        $result = $serializer->serialize($source);

        self::assertSame(
            [
                'scalar' => 'original',
                'model' => $testModel,
                'nested' => ['model' => $testModel],
            ],
            $source,
            'Source array must keep its values.',
        );

        $scalar = 'changed';

        self::assertSame(
            [
                'scalar' => 'original',
                'model' => [
                    'field1' => 'test',
                    'field2' => 2,
                ],
                'nested' => [
                    'model' => [
                        'field1' => 'test',
                        'field2' => 2,
                    ],
                ],
            ],
            $result,
            'Result must not follow later changes of the source.',
        );
    }

    public function testSerializeJsonSerializableResultIsNotProcessed(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        self::assertSame(
            ['model' => $model],
            $serializer->serialize(new JsonSerializableStub(['model' => $model])),
            'Object in the result must not be serialized again.',
        );
        self::assertSame(
            [['model' => $model]],
            $serializer->serialize([new JsonSerializableStub(['model' => $model])]),
            'Nested result must not be serialized again.',
        );
        self::assertNull(
            $serializer->serialize(new JsonSerializableStub(null)),
            "Result 'null' must be returned.",
        );
        self::assertSame(
            'text',
            $serializer->serialize(new JsonSerializableStub('text')),
            'Scalar result must be returned.',
        );
    }

    public function testSerializeModelErrorsResponseStatus(): void
    {
        $serializer = new Serializer();
        $model = new TestModel();

        $serializer->serialize($model);

        self::assertSame(
            200,
            Yii::$app->response->getStatusCode(),
            'Valid model must leave the status code.',
        );

        $model->addError('field1', 'Test error');

        self::assertSame(
            [
                'form' => [
                    [
                        'field' => 'field1',
                        'message' => 'Test error',
                    ],
                ],
                'id' => 1,
            ],
            $serializer->serialize(['form' => $model, 'id' => 1]),
            'Errors of a nested model must be serialized.',
        );
        self::assertSame(
            422,
            Yii::$app->response->getStatusCode(),
            "Model errors must set status '422'.",
        );
        self::assertSame(
            'Data Validation Failed.',
            Yii::$app->response->statusText,
            'Model errors must set the status text.',
        );
    }

    #[DataProviderExternal(SerializerProvider::class, 'requestedFields')]
    public function testSerializeRequestedFields(array $config, array $queryParams, array $fields, array $expand): void
    {
        $serializer = new Serializer($config);

        Yii::$app->request->setQueryParams($queryParams);

        $expected = [
            'fields' => $fields,
            'expand' => $expand,
        ];

        self::assertSame(
            $expected,
            $serializer->serialize(new RequestedFieldsArrayableStub()),
            'Requested fields must reach the model.',
        );
        self::assertSame(
            ['nested' => [$expected]],
            $serializer->serialize(['nested' => [new RequestedFieldsArrayableStub()]]),
            'Requested fields must reach a nested model.',
        );
        self::assertSame(
            [$expected],
            $serializer->serialize(new ArrayDataProvider([
                'allModels' => [new RequestedFieldsArrayableStub()],
                'pagination' => false,
            ])),
            'Requested fields must reach the models of a data provider.',
        );
    }

    public function testSerializeDataProviderWithMixedModels(): void
    {
        $serializer = new Serializer();
        $object = new stdClass();

        self::assertSame(
            [
                [
                    'field1' => 'test',
                    'field2' => 2,
                ],
                [
                    'id' => 1,
                    'model' => [
                        'field1' => 'test',
                        'field2' => 2,
                    ],
                    'none' => null,
                ],
                $object,
                'text',
            ],
            $serializer->serialize(new ArrayDataProvider([
                'allModels' => [
                    'a' => new TestModel(),
                    'b' => [
                        'id' => 1,
                        'model' => new TestModel(),
                        'none' => null,
                    ],
                    'c' => $object,
                    'd' => 'text',
                ],
                'pagination' => false,
            ])),
            'Each model must be serialized by its type, without its key.',
        );
    }

    #[DataProviderExternal(SerializerProvider::class, 'collection')]
    public function testSerializeCollection(array $config, bool $pagination, array $expected): void
    {
        Yii::$app->request->setHostInfo('http://localhost');

        $serializer = new Serializer($config);

        self::assertSame(
            $expected,
            $serializer->serialize(self::createCollection($pagination)),
            'Collection must use the configured envelopes.',
        );
        self::assertSame(
            ['nested' => $expected],
            $serializer->serialize(['nested' => self::createCollection($pagination)]),
            'Nested collection must be serialized the same way.',
        );
    }

    public function testSerializePaginationHeaders(): void
    {
        Yii::$app->request->setHostInfo('http://localhost');

        $headers = Yii::$app->response->getHeaders();

        $serializer = new Serializer();

        $serializer->serialize(self::createCollection(false));

        self::assertSame(
            [],
            $headers->toArray(),
            'No headers must be sent without pagination.',
        );

        $serializer->serialize(self::createCollection(true));

        self::assertEquals(
            [
                'x-pagination-total-count' => [3],
                'x-pagination-page-count' => [3],
                'x-pagination-current-page' => [2],
                'x-pagination-per-page' => [1],
                'link' => [
                    '<http://localhost/index.php?r=items&page=2&per-page=1>; rel=self, '
                    . '<http://localhost/index.php?r=items&page=1&per-page=1>; rel=first, '
                    . '<http://localhost/index.php?r=items&page=3&per-page=1>; rel=last, '
                    . '<http://localhost/index.php?r=items&page=1&per-page=1>; rel=prev, '
                    . '<http://localhost/index.php?r=items&page=3&per-page=1>; rel=next',
                ],
            ],
            $headers->toArray(),
            'Pagination must add the count and link headers.',
        );
    }

    public function testSerializePaginationHeadersWithCustomNames(): void
    {
        Yii::$app->request->setHostInfo('http://localhost');

        $serializer = new Serializer(
            [
                'totalCountHeader' => 'X-Total',
                'pageCountHeader' => 'X-Pages',
                'currentPageHeader' => 'X-Page',
                'perPageHeader' => 'X-Size',
            ],
        );

        $serializer->serialize(self::createCollection(true));

        $headers = Yii::$app->response->getHeaders()->toArray();

        unset($headers['link']);

        self::assertEquals(
            [
                'x-total' => [3],
                'x-pages' => [3],
                'x-page' => [2],
                'x-size' => [1],
            ],
            $headers,
            'Configured header names must be used.',
        );
    }

    public function testSerializeHeadRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'HEAD';

        Yii::$app->request->setHostInfo('http://localhost');

        $serializer = new Serializer(['collectionEnvelope' => 'items']);
        $invalidModel = new TestModel();

        $invalidModel->addError('field1', 'Test error');

        self::assertNull(
            $serializer->serialize(new TestModel()),
            "Model must yield 'null'.",
        );
        self::assertNull(
            $serializer->serialize(self::createCollection(true)),
            "Collection must yield 'null'.",
        );
        self::assertEquals(
            [3],
            Yii::$app->response->getHeaders()->get('X-Pagination-Total-Count', null, false),
            'Pagination headers must still be sent.',
        );
        self::assertSame(
            [
                'model' => null,
                'provider' => null,
                'json' => ['customField2' => 'test5/test6'],
                'scalar' => 1,
                'errors' => [
                    [
                        'field' => 'field1',
                        'message' => 'Test error',
                    ],
                ],
            ],
            $serializer->serialize(
                [
                    'model' => new TestModel(),
                    'provider' => self::createCollection(true),
                    'json' => new TestModel4(),
                    'scalar' => 1,
                    'errors' => $invalidModel,
                ],
            ),
            'Only models and collections must be dropped inside an array.',
        );
    }

    /**
     * When several elements of an array change the response, the last one must win.
     */
    public function testSerializeArrayChangesResponseInElementOrder(): void
    {
        Yii::$app->request->setHostInfo('http://localhost');

        $headers = Yii::$app->response->getHeaders();

        $serializer = new Serializer();

        $large = self::createCollection(true);

        $small = new ArrayDataProvider(
            [
                'allModels' => [['id' => 9]],
                'pagination' => ['route' => 'items'],
            ],
        );

        $serializer->serialize(
            [
                'first' => $large,
                'text',
                'nested' => [
                    1,
                    'second' => $small,
                ],
            ],
        );

        self::assertEquals(
            1,
            $headers->get('X-Pagination-Total-Count'),
            'Last collection must set the headers.',
        );

        $serializer->serialize(
            [
                'first' => $small,
                'text',
                'nested' => [
                    1,
                    'second' => $large,
                ],
            ],
        );

        self::assertEquals(
            3,
            $headers->get('X-Pagination-Total-Count'),
            'Headers must follow the element order.',
        );
    }

    /**
     * An overridden `serialize()` method must be called for every element of an array, including scalar ones.
     */
    public function testSerializeArrayCallsOverriddenSerialize(): void
    {
        $serializer = new ScalarConvertingSerializerStub();

        self::assertSame(
            '1.50',
            $serializer->serialize(1.5),
            'Scalar must reach the override.',
        );
        self::assertSame(
            [
                'total' => '10.00',
                'none' => 'n/a',
                'rows' => [
                    [
                        'id' => 1,
                        'price' => '0.33',
                        'model' => [
                            'field1' => 'test',
                            'field2' => 2,
                        ],
                    ],
                    [
                        'id' => 2,
                        'price' => 'n/a',
                        'model' => [
                            'field1' => 'test',
                            'field2' => 2,
                        ],
                    ],
                ],
            ],
            $serializer->serialize(
                [
                    'total' => 10.0,
                    'none' => null,
                    'rows' => [
                        [
                            'id' => 1,
                            'price' => 1 / 3,
                            'model' => new TestModel(),
                        ],
                        [
                            'id' => 2,
                            'price' => null,
                            'model' => new TestModel(),
                        ],
                    ],
                ],
            ),
            'Every nested value must be converted by the override.',
        );
        self::assertSame(
            [
                'array',
                'double',
                'NULL',
                'array',
                'array',
                'integer',
                'double',
                'object',
                'array',
                'integer',
                'NULL',
                'object',
            ],
            array_slice($serializer->types, 1),
            'Override must be called once per element, in order.',
        );
    }

    public function testSerializeArrayCallsOverriddenProtectedMethods(): void
    {
        $invalidModel = new TestModel();

        $invalidModel->addError('field1', 'Test error');

        $serializer = new class() extends Serializer {
            protected function serializeModel($model): array
            {
                return ['type' => 'model'] + parent::serializeModel($model);
            }

            protected function serializeModelErrors($model): array
            {
                return ['type' => 'errors', 'errors' => parent::serializeModelErrors($model)];
            }

            protected function serializeDataProvider($dataProvider): array
            {
                return ['type' => 'collection', 'rows' => parent::serializeDataProvider($dataProvider)];
            }
        };

        self::assertSame(
            [
                'id' => 1,
                'nested' => [
                    [
                        'type' => 'model',
                        'field1' => 'test',
                        'field2' => 2,
                    ],
                    [
                        'type' => 'errors',
                        'errors' => [
                            [
                                'field' => 'field1',
                                'message' => 'Test error',
                            ],
                        ],
                    ],
                    [
                        'type' => 'collection',
                        'rows' => [
                            ['id' => 1],
                            ['id' => 2],
                            ['id' => 3],
                        ],
                    ],
                    'text',
                ],
            ],
            $serializer->serialize(
                [
                    'id' => 1,
                    'nested' => [
                        new TestModel(),
                        $invalidModel,
                        self::createCollection(false),
                        'text',
                    ],
                ],
            ),
            'Nested values must use the overridden methods.',
        );
    }

    public function testSerializeArrayIgnoresSubclassMethodNamedAsPrivateMethod(): void
    {
        $serializer = new OwnSerializeObjectSerializerStub();

        self::assertSame(
            [
                'model' => [
                    'field1' => 'test',
                    'field2' => 2,
                ],
                'id' => 1,
            ],
            $serializer->serialize(['model' => new TestModel(), 'id' => 1]),
            'Object in an array must be serialized by its type.',
        );
        self::assertSame(
            [
                'field1' => 'test',
                'field2' => 2,
            ],
            $serializer->serialize(new TestModel()),
            'Object must be serialized by its type.',
        );
        self::assertSame(
            0,
            $serializer->calls,
            'Method of the subclass must not be called.',
        );
    }

    public function testSerializeArrayWithSubclassThatOnlyChangesProperties(): void
    {
        $serializer = new class() extends Serializer {
            public $collectionEnvelope = 'items';
        };

        self::assertSame(
            [
                'id' => 1,
                'rows' => [
                    [
                        'price' => 1.5,
                        'none' => null,
                    ],
                ],
                'model' => [
                    'field1' => 'test',
                    'field2' => 2,
                ],
                'provider' => [
                    'items' => [
                        ['id' => 1],
                        ['id' => 2],
                        ['id' => 3],
                    ],
                ],
            ],
            $serializer->serialize(
                [
                    'id' => 1,
                    'rows' => [
                        [
                            'price' => 1.5,
                            'none' => null,
                        ],
                    ],
                    'model' => new TestModel(),
                    'provider' => self::createCollection(false),
                ],
            ),
            'Subclass properties must apply and scalars stay unchanged.',
        );
    }

    /**
     * Creates a collection of three rows, showing the second page of one row when the pagination is enabled.
     */
    private static function createCollection(bool $pagination): ArrayDataProvider
    {
        return new ArrayDataProvider(
            [
                'allModels' => [
                    'a' => ['id' => 1],
                    'b' => ['id' => 2],
                    'c' => ['id' => 3],
                ],
                'pagination' => $pagination ? ['route' => 'items', 'pageSize' => 1, 'page' => 1] : false,
            ],
        );
    }
}

class TestModel extends Model
{
    public static $fields = ['field1', 'field2'];
    public static $extraFields = [];

    public $field1 = 'test';
    public $field2 = 2;
    public $extraField1 = 'testExtra';
    public $extraField2 = 42;
    public $extraField3;

    public function fields()
    {
        return static::$fields;
    }

    public function extraFields()
    {
        return static::$extraFields;
    }
}

class TestModel2 extends Model
{
    public static $fields = ['field3', 'field4'];
    public static $extraFields = [];

    public $field3 = 'test2';
    public $field4 = 8;
    public $extraField4 = 'testExtra2';

    public function fields()
    {
        return static::$fields;
    }

    public function extraFields()
    {
        return static::$extraFields;
    }
}

class TestModel3 extends Model implements JsonSerializable
{
    public static $fields = ['field3', 'field4'];
    public static $extraFields = [];

    public $field3 = 'test3';
    public $field4 = 'test4';
    public $extraField4 = 'testExtra2';

    public function fields()
    {
        return [
            'customField' => function () {
                return $this->field3 . '/' . $this->field4;
            },
        ];
    }

    public function extraFields()
    {
        return static::$extraFields;
    }

    #[ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return $this->getAttributes();
    }
}
class TestModel4 implements JsonSerializable
{
    public $field5 = 'test5';
    public $field6 = 'test6';

    #[ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return [
            'customField2' => $this->field5 . '/' . $this->field6,
        ];
    }
}

/**
 * @property-read mixed $testModel3
 * @property-read mixed $testModel4
 */
class TestModel5 extends Model
{
    public static $fields = ['field7', 'field8'];
    public static $extraFields = [];

    public $field7 = 'test7';
    public $field8 = 'test8';
    public $extraField4 = 'testExtra4';

    public function fields()
    {
        $fields = static::$fields;
        $fields['testModel3'] = function () {
            return $this->getTestModel3();
        };
        $fields['testModel4'] = function () {
            return $this->getTestModel4();
        };
        $fields['testModelArray'] = function () {
            return [$this->getTestModel3(), $this->getTestModel4()];
        };
        return $fields;
    }

    public function extraFields()
    {
        return static::$extraFields;
    }

    public function getTestModel3()
    {
        return new TestModel3();
    }

    public function getTestModel4()
    {
        return new TestModel4();
    }
}
