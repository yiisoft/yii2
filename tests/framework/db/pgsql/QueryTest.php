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
        $wrapped = new Expression('ABS(id / :size)', ['size' => 3]);
        $query = (new Query())->select([new Expression('COUNT(*) + :size', [':size' => 1]), $bucket, $wrapped])
            ->from('item')->groupBy([$group])->having(['>=', $bucket, 0])->orderBy([$wrapped]);

        $this->assertEquals([3, 4], $query->column($this->getConnection()));
    }

    public function testOrderByDistinctExpressionWithReorderedBindings(): void
    {
        $selected = new Expression('[[item.id]] / :size + :offset', [':size' => 3, ':offset' => 1]);
        $order = new class('id/:size + :offset', ['offset' => 1, 'size' => new PdoValue(3, \PDO::PARAM_STR)]) extends Expression {
            public function __toString()
            {
                return parent::__toString() . ' DESC';
            }
        };
        $items = (new Query())->select('id')->from('item')->where('id >= :offset', [':offset' => 2]);
        $query = (new Query())->select($selected)->distinct()->from(['item' => $items])->orderBy([$order]);

        $this->assertEquals([2, 1], $query->column($this->getConnection()));
    }

    public function testGroupByConditionWithBoundOperand(): void
    {
        $sql = 'CASE WHEN :enabled THEN id ELSE 0 END';
        $selected = new SimpleCondition(new Expression($sql, [':enabled' => true]), '>', 3);
        $group = new SimpleCondition(new Expression($sql, ['enabled' => 1]), '>', 3);
        $query = (new Query())->select([new Expression('COUNT(*)'), $selected])->from('item')
            ->groupBy([$group])->having($selected);

        $this->assertEquals([2], $query->column($this->getConnection()));
    }

    public function testRepeatedParameterUsesInferredType(): void
    {
        $query = (new Query())->select('id')->from('item')->where(['and',
            new Expression('id > :n', [':n' => 3]),
            new Expression(':n IS NOT NULL', [':n' => '3']),
            new Expression(':n + :n > 0', [':n' => 3]),
            new Expression("substring('abc' from :n) = 'c'", [':n' => 3]),
            ['exists', (new Query())->select('id')->from('item')->where(":n + :n < '10'", [':n' => 3])],
        ])->orderBy('id');

        $this->assertEquals([4, 5], $query->column($this->getConnection()));
    }

    public function testEarlierExpressionSuppliesPostgresParameterTypes(): void
    {
        $params = [':n' => 2, ':ids' => '{1,2}', ':enabled' => 1, ':duration' => '10 days'];
        $query = (new Query())
            ->select(new Expression(':n::int, :ids::int[], :enabled::bool, :duration::interval', $params))
            ->where(new Expression(
                ":n < '10' AND DATE '2000-01-01' + :n = DATE '2000-01-03' AND array_length(:ids, 1) = 2"
                . " AND :enabled = 'yes' AND :duration > '2 days'",
                [':enabled' => '1'] + $params
            ));

        $this->assertEquals(2, $query->scalar($this->getConnection()));
    }

    public function testPredicatesShareRangeTypeFromSelect(): void
    {
        $params = [':range' => '[1,2]'];
        $query = (new Query())->select(new Expression('lower(:range::numrange)'))->where(['and',
            new Expression('lower_inc(:range)', $params),
            new Expression('upper_inc(:range)', $params),
        ]);

        $this->assertEquals(1, $query->scalar($this->getConnection()));
    }

    public function testGroupByControlsEquivalentBindingsWithEmulatedPrepares(): void
    {
        $db = clone $this->getConnection();
        $db->emulatePrepare = true;
        $sql = 'CASE WHEN :enabled THEN id ELSE 0 END';
        $column = new Expression($sql, [':enabled' => 1]);
        $query = (new Query())->select($column)->from('item')
            ->groupBy([new Expression($sql, [':enabled' => '1'])])
            ->having(['>', $column, 0])->orderBy([$column]);

        $this->assertEquals([1, 2, 3, 4, 5], $query->column($db));
    }

    public function testIndependentTextParameter(): void
    {
        $offset = new Expression('ABS(id + :n)', [':n' => 1]);
        $length = new Expression('length(:n)', [':n' => 1]);
        $comparison = new Expression(":n <> 'abc'", [':n' => '1']);
        $query = (new Query())->select([$offset, $length])->from('item')
            ->where($comparison)
            ->params([':n' => 1])->groupBy(['ABS(id + :n)'])->having($comparison)->orderBy([$length, $offset]);

        $this->assertEquals([2, 3, 4, 5, 6], $query->column($this->getConnection()));
    }

    public function testOrderByKeepsIndependentParameters(): void
    {
        $db = $this->getConnection();
        $items = (new Query())->select(['id', 'valid' => new Expression("INTERVAL '1 day'")])->from('item');
        $query = (new Query())->select(new Expression('id + :a'))->from(['i' => $items])
            ->orderBy([new Expression('valid + :b'), new Expression('id + :c')]);
        list($sql, $params) = $db->getQueryBuilder()->build($query, [':a' => 1, ':b' => '1', ':c' => 1]);

        $this->assertEquals([2, 3, 4, 5, 6], $db->createCommand($sql, $params)->queryColumn());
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
        $literals = ['on' => "length('\\')"];
        if (version_compare($db->getServerVersion(), '19', '<')) {
            $literals = ['off' => "length('it\\'s')"] + $literals;
        }
        foreach ($literals as $mode => $literal) {
            $db->createCommand("SET standard_conforming_strings = $mode")->execute();
            $literal .= ' + length($é$:n$é$)';
            $query = (new Query())->select([
                new Expression(':n::int', [':n' => 1]),
                new Expression("$literal + :n + length('tail')", [':n' => 2]),
            ]);

            list($sql, $params) = $db->getQueryBuilder()->build($query);
            $this->assertSame("SELECT :n::int, $literal + :n1 + length('tail')", $sql);
            $this->assertSame([':n' => 1, ':n1' => 2], $params);
        }
    }
}
