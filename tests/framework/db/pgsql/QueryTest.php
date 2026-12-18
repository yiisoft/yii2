<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\pgsql;

use yii\db\Expression;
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

    public function testOrderByDistinctExpression(): void
    {
        $bucket = new Expression('id / :size', ['size' => 3]);
        $query = (new Query())->select([$bucket])->distinct()->from('item')->orderBy([$bucket]);

        $this->assertEquals([0, 1], $query->column($this->getConnection()));
    }

    public function testGroupByRenamedSelectedExpression(): void
    {
        $bucket = new Expression('id / :size', [':size' => 3]);
        $query = (new Query())->select([new Expression('COUNT(*) + :size', [':size' => 1]), 'bucket' => $bucket])
            ->from('item')->groupBy([$bucket])->orderBy([$bucket]);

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
}
