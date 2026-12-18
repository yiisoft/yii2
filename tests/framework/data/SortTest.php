<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\data;

use PHPUnit\Framework\Attributes\Group;
use Yii;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\data\Sort;
use yii\web\Controller;
use yii\web\UrlManager;
use yiiunit\TestCase;

/**
 * Unit test for {@see \yii\data\Sort} class.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
#[Group('data')]
class SortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication();
    }

    public function testGetOrders(): void
    {
        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
        ]);

        $orders = $sort->getOrders();
        $this->assertCount(3, $orders);
        $this->assertEquals(SORT_ASC, $orders['age']);
        $this->assertEquals(SORT_DESC, $orders['first_name']);
        $this->assertEquals(SORT_DESC, $orders['last_name']);

        $sort->enableMultiSort = false;
        $orders = $sort->getOrders(true);
        $this->assertCount(1, $orders);
        $this->assertEquals(SORT_ASC, $orders['age']);
    }

    public function testGetAttributeOrders(): void
    {
        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
        ]);

        $orders = $sort->getAttributeOrders();
        $this->assertCount(2, $orders);
        $this->assertEquals(SORT_ASC, $orders['age']);
        $this->assertEquals(SORT_DESC, $orders['name']);

        $sort->enableMultiSort = false;
        $orders = $sort->getAttributeOrders(true);
        $this->assertCount(1, $orders);
        $this->assertEquals(SORT_ASC, $orders['age']);
    }

    public function testGetAttributeOrder(): void
    {
        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
        ]);

        $this->assertEquals(SORT_ASC, $sort->getAttributeOrder('age'));
        $this->assertEquals(SORT_DESC, $sort->getAttributeOrder('name'));
        $this->assertNull($sort->getAttributeOrder('xyz'));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/20071
     */
    public function testGetAttributeOrdersWithEmptySortParamUsesDefaultOrder(): void
    {
        $sort = new Sort([
            'attributes' => ['age', 'name'],
            'params' => ['sort' => ''],
            'defaultOrder' => ['name' => SORT_DESC],
        ]);

        $this->assertSame(['name' => SORT_DESC], $sort->getAttributeOrders());
    }

    /**
     * In multi-sort mode an empty sort parameter means all sorting was switched off.
     * @see https://github.com/yiisoft/yii2/issues/19731
     */
    public function testGetAttributeOrdersWithEmptySortParamInMultiSortIgnoresDefaultOrder(): void
    {
        $sort = new Sort([
            'attributes' => ['age', 'name'],
            'params' => ['sort' => ''],
            'defaultOrder' => ['name' => SORT_DESC],
            'enableMultiSort' => true,
        ]);

        $this->assertSame([], $sort->getAttributeOrders());
    }

    public function testSetAttributeOrders(): void
    {
        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
        ]);

        $orders = [
            'age' => SORT_DESC,
            'name' => SORT_ASC,
        ];
        $sort->setAttributeOrders($orders);
        $this->assertEquals($orders, $sort->getAttributeOrders());

        $sort->enableMultiSort = false;
        $sort->setAttributeOrders($orders);
        $this->assertEquals(['age' => SORT_DESC], $sort->getAttributeOrders());
        $sort->setAttributeOrders($orders, false);
        $this->assertEquals($orders, $sort->getAttributeOrders());

        $orders = ['unexistingAttribute' => SORT_ASC];
        $sort->setAttributeOrders($orders);
        $this->assertEquals([], $sort->getAttributeOrders());
        $sort->setAttributeOrders($orders, false);
        $this->assertEquals($orders, $sort->getAttributeOrders());
    }

    public function testCreateSortParam(): void
    {
        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
            'route' => 'site/index',
        ]);

        $sort->params = ['sort' => 'age,-name'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('-age,-name', $sort->createSortParam('age'));
        $this->assertEquals('age', $sort->createSortParam('name'));

        $sort->params = ['sort' => 'age'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('-age', $sort->createSortParam('age'));

        $sort->params = ['sort' => '-age'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('', $sort->createSortParam('age'));

        $sort->params = ['sort' => 'age'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('name,age', $sort->createSortParam('name'));

        $sort->params = ['sort' => 'name,age'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('-name,age', $sort->createSortParam('name'));

        $sort->params = ['sort' => '-name,age'];
        $sort->getAttributeOrders(true);
        $this->assertEquals('age', $sort->createSortParam('name'));
    }

    public function testCreateUrl(): void
    {
        $manager = new UrlManager([
            'baseUrl' => '/',
            'ScriptUrl' => '/index.php',
            'cache' => null,
        ]);

        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => true,
            'urlManager' => $manager,
            'route' => 'site/index',
        ]);

        $this->assertEquals('/index.php?r=site%2Findex&sort=-age%2C-name', $sort->createUrl('age'));
        $this->assertEquals('/index.php?r=site%2Findex&sort=age', $sort->createUrl('name'));
    }

    public static function providerForLinkWithParams(): array
    {
        return [
            [true, null, '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age%2C-name" data-sort="-age,-name">Age</a>'],
            [false, null, '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age" data-sort="-age">Age</a>'],
            [true, ['age' => SORT_DESC], '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age%2C-name" data-sort="-age,-name">Age</a>'],
            [false, ['age' => SORT_DESC], '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age" data-sort="-age">Age</a>'],
        ];
    }

    /**
     * @dataProvider providerForLinkWithParams
     *
     * @param bool $enableMultiSort Whether to enable multi-sorting.
     * @param array|null $defaultOrder The default order that should be used when the current request does not specify any order.
     * @param string $link The expected link.
     */
    public function testLinkWithParams(bool $enableMultiSort, array|null $defaultOrder, string $link): void
    {
        $this->mockApplication();
        $manager = new UrlManager([
            'baseUrl' => '/',
            'scriptUrl' => '/index.php',
            'cache' => null,
        ]);

        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => 'age,-name',
            ],
            'enableMultiSort' => $enableMultiSort,
            'defaultOrder' => $defaultOrder,
            'urlManager' => $manager,
            'route' => 'site/index',
        ]);

        $this->assertEquals($link, $sort->link('age'));
    }

    public static function providerForLinkWithParamsAndPassedButEmptySort(): array
    {
        return [
            [null],
            [['age' => SORT_DESC]],
            [['age' => SORT_ASC]],
        ];
    }

    /**
     * @dataProvider providerForLinkWithParamsAndPassedButEmptySort
     *
     * @param array|null $defaultOrder The default order that should be used.
     */
    public function testLinkWithParamsAndPassedButEmptySort(array|null $defaultOrder): void
    {
        $this->mockApplication();
        $manager = new UrlManager([
            'baseUrl' => '/',
            'scriptUrl' => '/index.php',
            'cache' => null,
        ]);

        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'params' => [
                'sort' => '',
            ],
            'enableMultiSort' => true,
            'defaultOrder' => $defaultOrder,
            'urlManager' => $manager,
            'route' => 'site/index',
        ]);

        $this->assertEquals(
            '<a href="/index.php?r=site%2Findex&amp;sort=age" data-sort="age">Age</a>',
            $sort->link('age')
        );
    }

    public static function providerForLinkWithoutParams(): array
    {
        return [
            [false, null, '<a href="/index.php?r=site%2Findex&amp;sort=age" data-sort="age">Age</a>'],
            [false, ['age' => SORT_DESC], '<a class="desc" href="/index.php?r=site%2Findex&amp;sort=age" data-sort="age">Age</a>'],
            [false, ['age' => SORT_ASC], '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age" data-sort="-age">Age</a>'],
            [true, null, '<a href="/index.php?r=site%2Findex&amp;sort=age" data-sort="age">Age</a>'],
            [true, ['age' => SORT_DESC], '<a class="desc" href="/index.php?r=site%2Findex&amp;sort=" data-sort="">Age</a>'],
            [true, ['age' => SORT_ASC], '<a class="asc" href="/index.php?r=site%2Findex&amp;sort=-age" data-sort="-age">Age</a>'],
        ];
    }

    /**
     * @dataProvider providerForLinkWithoutParams
     *
     * @param bool $enableMultiSort Whether to enable multi-sorting.
     * @param array|null $defaultOrder The default order that should be used.
     * @param string $link The expected link.
     */
    public function testLinkWithoutParams(bool $enableMultiSort, array|null $defaultOrder, string $link): void
    {
        $this->mockApplication();
        $manager = new UrlManager([
            'baseUrl' => '/',
            'scriptUrl' => '/index.php',
            'cache' => null,
        ]);

        $sort = new Sort([
            'attributes' => [
                'age',
                'name' => [
                    'asc' => ['first_name' => SORT_ASC, 'last_name' => SORT_ASC],
                    'desc' => ['first_name' => SORT_DESC, 'last_name' => SORT_DESC],
                ],
            ],
            'enableMultiSort' => $enableMultiSort,
            'defaultOrder' => $defaultOrder,
            'urlManager' => $manager,
            'route' => 'site/index',
        ]);

        $this->assertEquals($link, $sort->link('age'));
    }

    public function testParseSortParam(): void
    {
        $sort = new CustomSort([
            'attributes' => [
                'age',
                'name',
            ],
            'params' => [
                'sort' => [
                    ['field' => 'age', 'dir' => 'asc'],
                    ['field' => 'name', 'dir' => 'desc'],
                ],
            ],
            'enableMultiSort' => true,
        ]);

        $this->assertEquals(SORT_ASC, $sort->getAttributeOrder('age'));
        $this->assertEquals(SORT_DESC, $sort->getAttributeOrder('name'));
    }

    /**
     * @see https://github.com/yiisoft/yii2/pull/13260
     */
    public function testGetExpressionOrders(): void
    {
        $sort = new Sort([
            'attributes' => [
                'name' => [
                    'asc' => '[[last_name]] ASC NULLS FIRST',
                    'desc' => '[[last_name]] DESC NULLS LAST',
                ],
            ],
        ]);

        $sort->params = ['sort' => '-name'];
        $orders = $sort->getOrders();
        $this->assertEquals(1, count($orders));
        $this->assertEquals('[[last_name]] DESC NULLS LAST', $orders[0]);

        $sort->params = ['sort' => 'name'];
        $orders = $sort->getOrders(true);
        $this->assertEquals(1, count($orders));
        $this->assertEquals('[[last_name]] ASC NULLS FIRST', $orders[0]);
    }

    public function testCreateUrlUsesActiveControllerRouteWhenSortRouteIsNull(): void
    {
        $this->mockWebApplication(
            [
                'components' => [
                    'urlManager' => [
                        'scriptUrl' => '/index.php',
                    ],
                ],
            ],
        );

        $controller = new Controller('post', Yii::$app);

        $controller->action = new Action('view', $controller);

        Yii::$app->controller = $controller;

        $sort = new Sort(
            [
                'attributes' => ['age'],
                'params' => [],
                'enableMultiSort' => true,
            ],
        );

        self::assertSame(
            '/index.php?r=post%2Fview&sort=age',
            $sort->createUrl('age'),
            "Active controller's `getRoute()` must be used as the route segment.",
        );
    }

    public function testCreateUrlFallsBackToRequestedRouteWhenControllerIsNull(): void
    {
        $this->mockWebApplication(
            [
                'components' => [
                    'urlManager' => [
                        'scriptUrl' => '/index.php',
                    ],
                ],
            ],
        );

        self::assertNull(
            Yii::$app->controller,
            'Mock must start with no active controller.',
        );

        Yii::$app->requestedRoute = 'user/index';

        $sort = new Sort(
            [
                'attributes' => ['age'],
                'params' => [],
                'enableMultiSort' => true,
            ],
        );

        self::assertSame(
            '/index.php?r=user%2Findex&sort=age',
            $sort->createUrl('age'),
            '`requestedRoute` must be used as the route segment.',
        );
    }

    public function testCreateUrlPrefersExplicitRouteOverRequestedRoute(): void
    {
        $this->mockWebApplication(
            [
                'components' => [
                    'urlManager' => [
                        'scriptUrl' => '/index.php',
                    ],
                ],
            ],
        );

        Yii::$app->requestedRoute = 'user/index';

        $sort = new Sort(
            [
                'attributes' => ['age'],
                'params' => [],
                'enableMultiSort' => true,
                'route' => 'admin/users',
            ],
        );

        self::assertSame(
            '/index.php?r=admin%2Fusers&sort=age',
            $sort->createUrl('age'),
            'Explicit `$route` must win over `requestedRoute`.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenNoRouteIsAvailable(): void
    {
        $this->mockWebApplication(
            [
                'components' => [
                    'urlManager' => [
                        'scriptUrl' => '/index.php',
                    ],
                ],
            ],
        );

        self::assertNull(
            Yii::$app->controller,
            'Mock must start with no active controller.',
        );
        self::assertEmpty(
            Yii::$app->requestedRoute,
            '`requestedRoute` must be empty for this scenario.',
        );

        $sort = new Sort(
            [
                'attributes' => ['age'],
                'params' => [],
                'enableMultiSort' => true,
            ],
        );

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'Unable to determine the route. Configure "Sort::$route" explicitly.',
        );

        $sort->createUrl('age');
    }
}

class CustomSort extends Sort
{
    /**
     * @param list<array{field: string, dir: string}> $params
     */
    protected function parseSortParam($params)
    {
        $attributes = [];
        foreach ($params as $item) {
            $attributes[] = ($item['dir'] == 'desc') ? '-' . $item['field'] : $item['field'];
        }

        return $attributes;
    }
}
