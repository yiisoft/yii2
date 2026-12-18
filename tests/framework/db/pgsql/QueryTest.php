<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\pgsql;

use yii\db\conditions\AndCondition;
use yii\db\conditions\SimpleCondition;
use yii\db\Expression;
use yii\db\PdoValue;
use yii\db\Query;

/**
 * @group db
 * @group pgsql
 */
class QueryTest extends \yiiunit\framework\db\QueryTest
{
    public $driverName = 'pgsql';

    public function testBooleanValues(): void
    {
        $db = $this->getConnection();
        $command = $db->createCommand();
        $command->batchInsert(
            'bool_values',
            ['bool_col'],
            [
                [true],
                [false],
            ]
        )->execute();

        $this->assertEquals(1, (new Query())->from('bool_values')->where('bool_col = TRUE')->count('*', $db));
        $this->assertEquals(1, (new Query())->from('bool_values')->where('bool_col = FALSE')->count('*', $db));
        $this->assertEquals(2, (new Query())->from('bool_values')->where('bool_col IN (TRUE, FALSE)')->count('*', $db));

        $this->assertEquals(1, (new Query())->from('bool_values')->where(['bool_col' => true])->count('*', $db));
        $this->assertEquals(1, (new Query())->from('bool_values')->where(['bool_col' => false])->count('*', $db));
        $this->assertEquals(2, (new Query())->from('bool_values')->where(['bool_col' => [true, false]])->count('*', $db));

        $this->assertEquals(1, (new Query())->from('bool_values')->where('bool_col = :bool_col', ['bool_col' => true])->count('*', $db));
        $this->assertEquals(1, (new Query())->from('bool_values')->where('bool_col = :bool_col', ['bool_col' => false])->count('*', $db));
    }

    public function testGroupBySelectedExpression(): void
    {
        $bucket = new Expression('id / :size', [':size' => 3]);
        $query = (new Query())->select([$bucket])->from('item')->groupBy([$bucket]);

        $this->assertCount(2, $query->column($this->getConnection()));
    }

    public function testGroupByConditionWithBoundOperand(): void
    {
        $minimum = new Expression(':minimum', [':minimum' => 3]);
        $condition = new AndCondition([
            new SimpleCondition('id', '>', $minimum),
            new SimpleCondition(new Expression('id + 1'), '>', $minimum),
        ]);
        $query = (new Query())->select([new Expression('COUNT(*)'), $condition])->from('item')
            ->groupBy([$condition])->having($condition);

        $this->assertEquals([2], $query->column($this->getConnection()));
    }

    public function testOrderByDistinctExpression(): void
    {
        $bucket = new Expression('id / :size', ['size' => 3]);
        $query = (new Query())->select([$bucket])->distinct()->from('item')->orderBy([$bucket]);

        $this->assertEquals([0, 1], $query->column($this->getConnection()));
    }

    public function testGroupByAndHavingUseRenamedSelectedExpression(): void
    {
        $bucket = new Expression('id / :size', [':size' => 3]);
        $query = (new Query())->select([new Expression('COUNT(*) + :size', [':size' => 1]), 'bucket' => $bucket])
            ->from('item')->groupBy([$bucket])->having(['>=', $bucket, 0])->orderBy([$bucket]);

        $this->assertEquals([3, 4], $query->column($this->getConnection()));
    }

    public function testOrderByDistinctExpressionWithReorderedBindings(): void
    {
        $selected = new Expression('id / :size + :offset', [':size' => 3, ':offset' => 1]);
        $order = new Expression('id/:size + :offset DESC', ['offset' => 1, 'size' => 3]);
        $query = (new Query())->select($selected)->distinct()->from('item')->orderBy([$order]);

        $this->assertEquals([2, 1], $query->column($this->getConnection()));
    }

    public function testOrderBySharedQueryParameter(): void
    {
        $query = (new Query())->select([new Expression('id + :n'), new Expression('id * :n', ['n' => 2])])
            ->params([':n' => 2])->distinct()->from('item')
            ->orderBy([new Expression('id * :n DESC', [':n' => 2])]);

        $this->assertEquals([7, 6, 5, 4, 3], $query->column($this->getConnection()));
    }

    public function testDistinctOrderByWithConflictingSubqueryParameter(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $items = (new Query())->select('id')->from('item')->where('id = :n', [':n' => 5]);
        $query = (new Query())->select($offset)->distinct()->from(['items' => $items])->orderBy([$offset]);

        $this->assertEquals([6], $query->column($this->getConnection()));
    }

    public function testUnionMemberWithExplicitParameter(): void
    {
        $query = (new Query())->select(new Expression(':n::int', [':n' => 1]))
            ->union((new Query())->select(new Expression(':n::int'))->params(['n' => 2]));

        $this->assertEqualsCanonicalizing([1, 2], $query->column($this->getConnection()));
    }

    public function testOrderByCustomExpression(): void
    {
        $selected = new Expression('id + :n', [':n' => 1]);
        $order = new class('id + :n', [':n' => 1]) extends Expression {
            public function __toString()
            {
                return parent::__toString() . ' DESC';
            }
        };
        $query = (new Query())->select($selected)->distinct()->from('item')->orderBy([$order]);

        $this->assertEquals([6, 5, 4, 3, 2], $query->column($this->getConnection()));
    }

    public function testDistinctWithEquivalentTypedParameters(): void
    {
        $select = new Expression('id + :n', [':n' => new PdoValue(1, \PDO::PARAM_INT)]);
        $order = new Expression('id + :n DESC', ['n' => new PdoValue(1, \PDO::PARAM_INT)]);
        $query = (new Query())->select($select)->distinct()->from('item')->orderBy([$order]);

        $this->assertEquals([6, 5, 4, 3, 2], $query->column($this->getConnection()));
    }

    public function testOrderByDistinctIntegerBoundAsText(): void
    {
        $select = new Expression('id + :n', [':n' => 1]);
        $order = new Expression('id + :n DESC', [':n' => new PdoValue(1, \PDO::PARAM_STR)]);
        $query = (new Query())->select($select)->from('item')->distinct()->orderBy([$order]);

        $this->assertEquals([6, 5, 4, 3, 2], $query->column($this->getConnection()));
    }

    public function testUnionKeepsInheritedParameter(): void
    {
        $outer = (new Query())->select(new Expression(':n::int, :qp1::int'))->params([':n' => 1, ':qp1' => 99]);
        $member = (new Query())->select(new Expression(':n::int, :qp1::int'))->from('item')
            ->params(['n' => 2])->where(['id' => 5]);
        $rows = $outer->union($member)->createCommand($this->getConnection())->queryAll(\PDO::FETCH_NUM);

        $this->assertEqualsCanonicalizing([[1, 99], [2, 99]], $rows);
    }

    public function testUnionWithNestedComments(): void
    {
        $outer = (new Query())->select(new Expression(":n::int, ''", [':n' => 1]));
        $member = (new Query())->select(new Expression("/* outer /* inner */ ' :n */ :n::int, ''"))->params([':n' => 2]);

        list($sql, $params) = $this->getConnection()->getQueryBuilder()->build($outer->union($member));

        $this->assertStringContainsString("/* outer /* inner */ ' :n */ :n1::int, ''", $sql);
        $this->assertSame([':n' => 1, ':n1' => 2], $params);
    }

    public function testEquivalentBindingFormats(): void
    {
        $select = new Expression('id + :n', [':n' => new PdoValue(1, \PDO::PARAM_INT)]);
        $group = new Expression('id + :n', [':n' => [1, \PDO::PARAM_INT]]);
        $order = new Expression('id + :n DESC', ['n' => 1]);
        $query = (new Query())->select($select)->from('item')->groupBy([$group])->orderBy([$order]);

        $this->assertEquals([6, 5, 4, 3, 2], $query->column($this->getConnection()));
    }

    public function testStandardConformingBackslashes(): void
    {
        $query = (new Query())->select([
            'first' => new Expression(':n::int', [':n' => 1]),
            'second' => new Expression("length('\\') + :n + length('tail')", [':n' => 2]),
        ]);

        $this->assertEquals(['first' => 1, 'second' => 7], $query->one($this->getConnection()));
    }

    public function testCustomBuilderRetainsBindings(): void
    {
        $db = $this->getConnection();
        $builder = new class($db->getQueryBuilder()) extends \yii\db\ExpressionBuilder {
            public function build(\yii\db\ExpressionInterface $expression, array &$params = [])
            {
                return parent::build($expression, $params) . ' + 1';
            }
        };
        $db->getQueryBuilder()->setExpressionBuilders([Expression::class => get_class($builder)]);
        $item = new Expression('id + :n', [':n' => 1]);
        $query = (new Query())->select(['next' => $item])->from('item')->distinct()->orderBy([$item]);

        $this->assertEquals([3, 4, 5, 6, 7], array_column($query->all($db), 'next'));
    }
}
