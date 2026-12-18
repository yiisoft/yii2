<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\pgsql;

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

    public function testGroupByAndHavingUseRenamedSelectedExpression(): void
    {
        $bucket = new Expression('id / :size', [':size' => new PdoValue(3, \PDO::PARAM_INT)]);
        $group = new Expression('id / :size', ['size' => [3, \PDO::PARAM_INT]]);
        $query = (new Query())->select([new Expression('COUNT(*) + :size', [':size' => 1]), 'bucket' => $bucket])
            ->from('item')->groupBy([$group])->having(['>=', $bucket, 0])->orderBy([$bucket]);

        $this->assertEquals([3, 4], $query->column($this->getConnection()));
    }

    public function testOrderByDistinctExpressionWithReorderedBindings(): void
    {
        $selected = new Expression('id / :size + :offset', [':size' => 3, ':offset' => 1]);
        $order = new Expression('id/:size + :offset DESC', ['offset' => 1, 'size' => new PdoValue(3, \PDO::PARAM_STR)]);
        $query = (new Query())->select($selected)->distinct()->from('item')->orderBy([$order]);

        $this->assertEquals([2, 1], $query->column($this->getConnection()));
    }

    public function testGroupByConditionWithBoundOperand(): void
    {
        $condition = new SimpleCondition(new Expression('id + :offset', [':offset' => 1]), '>', 4);
        $query = (new Query())->select([new Expression('COUNT(*)'), $condition])->from('item')
            ->groupBy([$condition])->having($condition);

        $this->assertEquals([2], $query->column($this->getConnection()));
    }

    public function testDistinctOrderByWithConflictingSubqueryParameter(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $items = (new Query())->select('id')->from('item')->where('id = :n', [':n' => 5]);
        $query = (new Query())->select($offset)->params([':n' => 1])->distinct()->from(['items' => $items])->orderBy([$offset]);

        $this->assertEquals([6], $query->column($this->getConnection()));
    }

    public function testIndependentTextParameter(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $length = new Expression('length(:n)', [':n' => '1']);
        $comparison = new Expression(":n <> 'abc'", [':n' => '1']);
        $query = (new Query())->select([$offset, $length])->from('item')
            ->where(['and', $comparison, new Expression(':n IS NOT NULL', [':n' => 1])])
            ->groupBy([$offset])->having($comparison)->orderBy([$length, $offset]);

        $this->assertEquals([2, 3, 4, 5, 6], $query->column($this->getConnection()));
    }

    public function testUnionKeepsInheritedParameter(): void
    {
        $outer = (new Query())->select(new Expression(':n::int, :qp1::int'))->params([':n' => 1, ':qp1' => 99]);
        $member = (new Query())->select(new Expression("/* outer /* inner */ ' */ :n::int, :qp1::int"))->from('item')
            ->params(['n' => 2])->where(['id' => 5]);
        $rows = $outer->union($member)->createCommand($this->getConnection())->queryAll(\PDO::FETCH_NUM);

        $this->assertEqualsCanonicalizing([[1, 99], [2, 99]], $rows);
    }

    public function testPostgresStringEscapes(): void
    {
        $db = $this->getConnection();
        // PDO's own placeholder parser differs before PHP 8.4. Check the SQL Yii passes to it.
        foreach (['off' => "length('it\\'s')", 'on' => "length('\\')"] as $mode => $literal) {
            $db->createCommand("SET standard_conforming_strings = $mode")->execute();
            $query = (new Query())->select([
                new Expression(':n::int', [':n' => 1]),
                new Expression("$literal + :n + length('tail')", [':n' => 2]),
            ]);

            list($sql, $params) = $db->getQueryBuilder()->build($query);
            $this->assertSame("SELECT :n::int, $literal + :n1 + length('tail')", $sql);
            $this->assertSame([':n' => 1, ':n1' => 2], $params);
        }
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
}
