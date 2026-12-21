<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\data;

use stdClass;
use yii\base\DynamicModel;
use yii\data\DataFilter;
use yiiunit\data\base\Singer;
use yiiunit\TestCase;

/**
 * @group data
 */
class DataFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    // Tests :

    public function testSetupSearchModel(): void
    {
        $builder = new DataFilter();

        $model = new Singer();
        $builder->setSearchModel($model);
        $this->assertSame($model, $builder->getSearchModel());

        $builder->setSearchModel(Singer::class);
        $model = $builder->getSearchModel();
        $this->assertTrue($model instanceof Singer);

        $builder->setSearchModel([
            'class' => Singer::class,
            'scenario' => 'search',
        ]);
        $model = $builder->getSearchModel();
        $this->assertTrue($model instanceof Singer);
        $this->assertEquals('search', $model->getScenario());

        $builder->setSearchModel(function () {
            return (new DynamicModel(['name' => null, 'price' => null]))
                ->addRule(['name'], 'string', ['max' => 128])
                ->addRule(['price'], 'number');
        });
        $model = $builder->getSearchModel();
        $this->assertTrue($model instanceof DynamicModel);

        $this->expectException('yii\base\InvalidConfigException');
        // @phpstan-ignore argument.type (We intentionally pass an invalid value here to test its processing)
        $builder->setSearchModel(new stdClass());
    }

    public function testLoad(): void
    {
        $filterValue = [
            'name' => 'value',
        ];

        $builder = new DataFilter();

        $this->assertTrue($builder->load(['filter' => $filterValue]));
        $this->assertEquals($filterValue, $builder->getFilter());

        $this->assertFalse($builder->load([]));

        $builder = new DataFilter();
        $builder->filterAttributeName = 'search';

        $builder->load(['filter' => $filterValue]);
        $this->assertNull($builder->getFilter());

        $builder->load(['search' => $filterValue]);
        $this->assertEquals($filterValue, $builder->getFilter());
    }

    /**
     * Data provider for [[testValidate()]].
     * @return array test data.
     */
    public static function dataProviderValidate(): array
    {
        return [
            [
                [],
                true,
                [],
            ],
            [
                null,
                true,
                [],
            ],
            [
                '',
                false,
                [
                    'The format of Filter is invalid.',
                ],
            ],
            [
                [
                    'name' => 'foo',
                    'number' => '10',
                ],
                true,
                [],
            ],
            [
                [
                    'fake' => 'foo',
                    'number' => '10',
                ],
                false,
                [
                    'Unknown filter attribute "fake"',
                ],
            ],
            [
                [
                    'and' => [
                        [
                            'name' => ['eq' => 'foo'],
                        ],
                        [
                            'number' => ['in' => [1, 5, 8]],
                        ],
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'and' => [
                        'name' => ['eq' => 'foo'],
                        'number' => ['in' => [1, 5, 8]],
                    ],
                ],
                false,
                [
                    'Operator "and" requires multiple operands.',
                ],
            ],
            [
                [
                    'not' => ['name' => 'foo'],
                ],
                true,
                [],
            ],
            [
                [
                    'and' => [
                        [
                            'not' => ['name' => 'foo'],
                        ],
                        [
                            'number' => ['in' => [1, 5, 8]],
                        ],
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'name' => ['foo'],
                ],
                false,
                [
                    'Name must be a string.',
                ],
            ],
            [
                [
                    'number' => [
                        'gt' => 10,
                        'lt' => 20,
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'gt' => 10,
                ],
                false,
                [
                    'Operator "gt" must be used with a search attribute.',
                ],
            ],
            [
                [
                    'date' => [
                        'gt' => '2015-05-05',
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'time' => [
                        'gt' => '15:07:22',
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'datetime' => [
                        'gt' => '2015-05-05 15:07:22',
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'name' => [
                        'eq' => 'NULL',
                    ],
                ],
                true,
                [],
            ],
            [
                [
                    'name' => 'NULL',
                ],
                true,
                [],
            ],
            [
                [
                    'name' => [
                        'neq' => 'NULL',
                    ],
                ],
                true,
                [],
            ],
        ];
    }

    /**
     * @depends testSetupSearchModel
     *
     * @dataProvider dataProviderValidate
     *
     * @param array $filter
     * @param bool $expectedResult
     * @param array $expectedErrors
     */
    public function testValidate($filter, $expectedResult, $expectedErrors): void
    {
        $builder = new DataFilter();
        $searchModel = (new DynamicModel([
                'name' => null,
                'number' => null,
                'price' => null,
                'tags' => null,
                'datetime' => null,
                'date' => null,
                'time' => null,
            ]))
            ->addRule('name', 'string')
            ->addRule('number', 'integer', ['min' => 0, 'max' => 100])
            ->addRule('price', 'number')
            ->addRule('tags', 'each', ['rule' => ['string']])
            ->addRule('datetime', 'datetime', ['format' => 'YYYY-MM-dd HH:mm:ss'])
            ->addRule('date', 'datetime', ['format' => 'YYYY-MM-dd'])
            ->addRule('time', 'datetime', ['format' => 'HH:mm:ss']);

        $builder->setSearchModel($searchModel);

        $builder->filter = $filter;
        $this->assertEquals($expectedResult, $builder->validate());
        $this->assertEquals($expectedErrors, $builder->getErrors('filter'));
    }

    /**
     * Data provider for [[testNormalize()]].
     * @return array test data.
     */
    public static function dataProviderNormalize(): array
    {
        return [
            [
                [],
                [],
            ],
            [
                null,
                [],
            ],
            [
                '',
                [],
            ],
            [
                [
                    'name' => 'foo',
                    'number' => '10',
                ],
                [
                    'name' => 'foo',
                    'number' => '10',
                ],
            ],
            [
                [
                    'number' => [
                        'gt' => 10,
                        'lt' => 20,
                    ],
                ],
                [
                    'number' => [
                        '>' => 10,
                        '<' => 20,
                    ],
                ],
            ],
            [
                [
                    'name' => [
                        'like' => 'foo',
                    ],
                ],
                [
                    'name' => [
                        'LIKE' => 'foo',
                    ],
                ],
            ],
            [
                [
                    'and' => [
                        [
                            'name' => ['eq' => 'foo'],
                        ],
                        [
                            'number' => ['gte' => 15],
                        ],
                    ],
                ],
                [
                    'AND' => [
                        [
                            'name' => ['=' => 'foo'],
                        ],
                        [
                            'number' => ['>=' => 15],
                        ],
                    ],
                ],
            ],
            [
                [
                    'authorName' => 'John',
                    'number' => '10',
                ],
                [
                    '{{author}}.[[name]]' => 'John',
                    'number' => '10',
                ],
            ],
            [
                [
                    'date' => '2015-06-06',
                ],
                [
                    'date' => '2015-06-06',
                ],
            ],
            [
                [
                    'time' => '17:46:12',
                ],
                [
                    'time' => '17:46:12',
                ],
            ],
            [
                [
                    'datetime' => '2015-06-06 17:46:12',
                ],
                [
                    'datetime' => '2015-06-06 17:46:12',
                ],
            ],
            [
                [
                    'name' => 'NULL',
                ],
                [
                    'name' => null,
                ],
            ],
        ];
    }

    /**
     * @depends testValidate
     *
     * @dataProvider dataProviderNormalize
     *
     * @param array $filter
     * @param array $expectedResult
     */
    public function testNormalize($filter, $expectedResult): void
    {
        $builder = new DataFilter();
        $searchModel = (new DynamicModel([
                'name' => null,
                'number' => null,
                'price' => null,
                'tags' => null,
                'datetime' => null,
                'date' => null,
                'time' => null,
            ]))
            ->addRule('name', 'string')
            ->addRule('number', 'integer', ['min' => 0, 'max' => 100])
            ->addRule('price', 'number')
            ->addRule('tags', 'each', ['rule' => ['string']])
            ->addRule('datetime', 'datetime', ['format' => 'YYYY-MM-dd HH:mm:ss'])
            ->addRule('date', 'datetime', ['format' => 'YYYY-MM-dd'])
            ->addRule('time', 'datetime', ['format' => 'HH:mm:ss']);

        $builder->setSearchModel($searchModel);
        $builder->attributeMap = [
            'authorName' => '{{author}}.[[name]]',
        ];

        $builder->filter = $filter;
        $this->assertEquals($expectedResult, $builder->normalize(false));
    }

    public function testNormalizeNonDefaultNull(): void
    {
        $builder = new DataFilter();
        $builder->nullValue = 'abcde';
        $builder->setSearchModel((new DynamicModel(['name' => null]))->addRule('name', 'string'));
        $builder->filter = ['name' => 'abcde'];
        $this->assertEquals(['name' => null], $builder->normalize(false));
    }

    public function testSetSearchAttributeTypes(): void
    {
        $builder = new DataFilter();
        $types = ['name' => DataFilter::TYPE_STRING, 'number' => DataFilter::TYPE_INTEGER];
        $builder->setSearchAttributeTypes($types);
        $this->assertSame($types, $builder->getSearchAttributeTypes());
    }

    public function testDetectSearchAttributeTypesBoolean(): void
    {
        $builder = new DataFilter();
        $model = (new DynamicModel(['active' => null]))
            ->addRule('active', 'boolean');
        $builder->setSearchModel($model);
        $types = $builder->getSearchAttributeTypes();
        $this->assertSame(DataFilter::TYPE_BOOLEAN, $types['active']);
    }

    public function testDetectSearchAttributeTypeFallsBackToString(): void
    {
        $builder = new DataFilter();
        $model = (new DynamicModel(['name' => null]))
            ->addRule('name', 'required');
        $builder->setSearchModel($model);
        $types = $builder->getSearchAttributeTypes();
        $this->assertSame(DataFilter::TYPE_STRING, $types['name']);
    }

    public function testGetSearchModelThrowsExceptionForNonModel(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(function () {
            return new stdClass();
        });
        $this->expectException('yii\base\InvalidConfigException');
        $builder->getSearchModel();
    }

    public function testParseErrorMessageFallback(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel((new DynamicModel(['name' => null]))->addRule('name', 'string'));
        $builder->setErrorMessages([]);
        $builder->filter = 'invalid';
        $builder->validate();
        $this->assertSame('The format of Filter is invalid.', $builder->getFirstError('filter'));
    }

    public function testValidateMixedOperatorAndValue(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['number' => null]))
                ->addRule('number', 'integer')
        );
        $builder->filter = [
            'number' => [
                'gt' => 10,
                'invalid_key' => 20,
            ],
        ];
        $this->assertFalse($builder->validate());
        $this->assertSame(
            ['Condition for "number" should be either a value or valid operator specification.'],
            $builder->getErrors('filter')
        );
    }

    public function testValidateUnsupportedOperatorType(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['name' => null]))
                ->addRule('name', 'string')
        );
        $builder->filter = [
            'name' => [
                'gt' => 'foo',
            ],
        ];
        $this->assertFalse($builder->validate());
        $this->assertSame(
            ['"name" does not support operator "gt".'],
            $builder->getErrors('filter')
        );
    }

    public function testValidateMultiValueOperatorRequiresArray(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['number' => null]))
                ->addRule('number', 'integer')
        );
        $builder->filter = [
            'number' => [
                'in' => 'not-array',
            ],
        ];
        $this->assertFalse($builder->validate());
        $this->assertSame(
            ['Operator "in" requires multiple operands.'],
            $builder->getErrors('filter')
        );
    }

    public function testBuildWithValidation(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['name' => null]))
                ->addRule('name', 'string')
        );
        $builder->filter = 'invalid';
        $this->assertFalse($builder->build());
    }

    public function testBuildSuccess(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['name' => null]))
                ->addRule('name', 'string')
        );
        $builder->filter = ['name' => 'test'];
        $result = $builder->build();
        $this->assertSame(['name' => 'test'], $result);
    }

    public function testNormalizeWithValidationFailure(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['name' => null]))
                ->addRule('name', 'string')
        );
        $builder->filter = 'invalid';
        $this->assertFalse($builder->normalize());
    }

    public function testMagicPropertyAccess(): void
    {
        $builder = new DataFilter();
        $this->assertTrue($builder->canGetProperty('filter'));
        $this->assertTrue($builder->canSetProperty('filter'));
        $builder->filter = ['name' => 'test'];
        $this->assertSame(['name' => 'test'], $builder->filter);
        $this->assertTrue(isset($builder->filter));
        unset($builder->filter);
        $this->assertFalse(isset($builder->filter));
    }

    public function testMagicPropertyAccessNonFilter(): void
    {
        $builder = new DataFilter();
        $this->assertTrue($builder->canGetProperty('filterAttributeName'));
        $this->assertTrue($builder->canSetProperty('filterAttributeName'));
    }

    public function testMagicGetNonFilterThrows(): void
    {
        $builder = new DataFilter();
        $this->expectException('yii\base\UnknownPropertyException');
        $builder->__get('nonExistent');
    }

    public function testMagicSetNonFilterThrows(): void
    {
        $builder = new DataFilter();
        $this->expectException('yii\base\UnknownPropertyException');
        $builder->__set('nonExistent', 'value');
    }

    public function testMagicIssetNonFilter(): void
    {
        $builder = new DataFilter();
        $this->assertFalse(isset($builder->nonExistent));
    }

    public function testMagicUnsetNonFilterThrows(): void
    {
        $builder = new DataFilter();
        $this->expectException('yii\base\InvalidCallException');
        unset($builder->nonExistent);
    }

    public function testDetectSearchAttributeTypeDateAndTime(): void
    {
        $builder = new DataFilter();
        $model = (new DynamicModel(['date' => null, 'time' => null]))
            ->addRule('date', 'date', ['format' => 'php:Y-m-d'])
            ->addRule('time', 'time', ['format' => 'php:H:i:s']);
        $builder->setSearchModel($model);
        $types = $builder->getSearchAttributeTypes();
        $this->assertSame(DataFilter::TYPE_DATE, $types['date']);
        $this->assertSame(DataFilter::TYPE_TIME, $types['time']);
    }

    public function testParseErrorMessageUnknownKey(): void
    {
        $builder = new DataFilter();
        $builder->setSearchModel(
            (new DynamicModel(['name' => null]))
                ->addRule('name', 'string')
        );
        $ref = new \ReflectionProperty($builder, '_errorMessages');
        if (PHP_VERSION_ID < 80100) {
            $ref->setAccessible(true);
        }
        $ref->setValue($builder, ['someKey' => 'some message']);
        $builder->filter = 'invalid';
        $builder->validate();
        $this->assertSame('The format of Filter is invalid.', $builder->getFirstError('filter'));
    }

    public function testGetErrorMessagesCallback(): void
    {
        $builder = new DataFilter();
        $ref = new \ReflectionProperty($builder, '_errorMessages');
        if (PHP_VERSION_ID < 80100) {
            $ref->setAccessible(true);
        }
        $ref->setValue($builder, function () {
            return ['unsupportedOperatorType' => 'Callback message'];
        });
        $messages = $builder->getErrorMessages();
        $this->assertSame('Callback message', $messages['unsupportedOperatorType']);
        $this->assertArrayHasKey('unknownAttribute', $messages);
    }

    public function testValidateAttributeValueUnsafe(): void
    {
        $builder = new DataFilter();
        $model = (new DynamicModel(['name' => null]))
            ->addRule('name', 'string');
        $builder->setSearchModel($model);
        $builder->setSearchAttributeTypes(['name' => DataFilter::TYPE_STRING, 'fake' => DataFilter::TYPE_STRING]);
        $builder->filter = ['fake' => 'value'];
        $this->assertFalse($builder->validate());
        $this->assertStringContainsString('fake', (string) $builder->getFirstError('filter'));
    }

    public function testAttributes(): void
    {
        $builder = new DataFilter();
        $this->assertSame(['filter'], $builder->attributes());

        $builder->filterAttributeName = 'search';
        $this->assertSame(['search'], $builder->attributes());
    }

    public function testFormName(): void
    {
        $builder = new DataFilter();
        $this->assertSame('', $builder->formName());
    }

    public function testSetupErrorMessages(): void
    {
        $builder = new DataFilter();
        $builder->setErrorMessages([
            'unsupportedOperatorType' => 'Test message',
        ]);

        $errorMessages = $builder->getErrorMessages();
        $this->assertEquals('Test message', $errorMessages['unsupportedOperatorType']);
        $this->assertTrue(isset($errorMessages['unknownAttribute']));

        $builder->setErrorMessages(function () {
            return [
                'unsupportedOperatorType' => 'Test message callback',
            ];
        });
        $errorMessages = $builder->getErrorMessages();
        $this->assertEquals('Test message callback', $errorMessages['unsupportedOperatorType']);
        $this->assertTrue(isset($errorMessages['unknownAttribute']));
    }
}
