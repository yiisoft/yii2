<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\sqlite;

use yii\db\Expression;
use yii\db\ExpressionInterface;
use yii\db\PdoValue;
use yii\db\Query;

/**
 * @group db
 * @group sqlite
 */
class QueryTest extends \yiiunit\framework\db\QueryTest
{
    protected $driverName = 'sqlite';

    public function testUnion(): void
    {
        $connection = $this->getConnection();
        $query = new Query();
        $query->select(['id', 'name'])
            ->from('item')
            ->union(
                (new Query())
                    ->select(['id', 'name'])
                    ->from(['category'])
            );
        $result = $query->all($connection);
        $this->assertNotEmpty($result);
        $this->assertCount(7, $result);
    }

    public function testUnionOrderByMatchingColumn(): void
    {
        $left = new Expression('typeof(:n)', [':n' => 1]);
        $right = new Expression('quote(:n)', [':n' => '1']);
        $order = new Expression('typeof(:n) DESC', [':n' => new PdoValue(1, \PDO::PARAM_STR)]);
        $query = (new Query())->select($left)->union((new Query())->select($right)->orderBy([$order]));

        $this->assertSame(['integer', "'1'"], $query->column($this->getConnection()));
    }

    public function testUnionPreservesGroupAndSubqueryParameterTypes(): void
    {
        $group = new Expression("CASE WHEN typeof(:n) = 'text' THEN id ELSE 0 END", [':n' => '1']);
        $order = new Expression("CASE WHEN typeof(:n) = 'text' THEN -id ELSE id END", [':n' => '1']);
        $items = (new Query())->select('id')->from('item')->orderBy([$order])->limit(2);
        $query = (new Query())->select(new Expression('SUM(id) + :n', [':n' => 1]))
            ->from(['items' => $items])->groupBy([$group])->union((new Query())->select(new Expression('0')));

        $this->assertEqualsCanonicalizing([0, 5, 6], $query->column($this->getConnection()));
    }

    public function testUnionOrderByRenamedIntermediateExpression(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $query = (new Query())->select(new Expression('id + :n', [':n' => 10]))->from('item')
            ->union((new Query())->select($offset)->from('item'))
            ->union((new Query())->select('id')->from('item')->orderBy([$offset]));

        $this->assertEquals([1, 2, 3, 4, 5, 6, 11, 12, 13, 14, 15], $query->column($this->getConnection()));
    }

    public function testUnionMemberWithExplicitParameter(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $member = new class extends Query {
            public $calls = 0;

            public function prepare($builder)
            {
                ++$this->calls;
                return $this->params([':n' => 10]);
            }
        };
        $member->select(new Expression('id + :n'))->from('item')->orderBy([$offset]);
        $query = (new Query())->select($offset)->from('item')->union($member);

        $this->assertEquals([2, 3, 4, 5, 6, 11, 12, 13, 14, 15], $query->column($this->getConnection()));
        $this->assertSame(1, $member->calls);
    }

    public function testUnionReservesOuterParameterNames(): void
    {
        $outer = (new Query())->select(new Expression(':x, :n2, :qp2', [':x' => 1, ':n2' => 99, ':qp2' => 98]));
        $member = (new Query())->select([
            new Expression(':n', [':n' => 1]),
            new Expression(':n', [':n' => 2]),
            new Expression(':qp2'),
        ])->from('item')->params([':x' => 2])->where('id = :x');

        $rows = $outer->union($member)->createCommand($this->getConnection())->queryAll(\PDO::FETCH_NUM);

        $this->assertEqualsCanonicalizing([[1, 99, 98], [1, 2, 98]], $rows);
    }

    public function testDollarInIdentifier(): void
    {
        $items = (new Query())->select(['a$tag$' => 'id'])->from('item');
        $query = (new Query())->select([new Expression('a$tag$'), new Expression(':n', [':n' => 7])])
            ->from(['items' => $items])->where(':n = a$tag$', [':n' => 5]);

        $this->assertEquals([[5, 7]], $query->createCommand($this->getConnection())->queryAll(\PDO::FETCH_NUM));
    }

    public function testNonAsciiParameterNames(): void
    {
        $query = (new Query())->select([
            'first' => new Expression(':n + :имя', [':n' => 1, ':имя' => 2]),
            'second' => new Expression(':n + :né + :имя', [':n' => 3, ':né' => 4, ':имя' => 5]),
        ]);

        $this->assertEquals(['first' => 3, 'second' => 12], $query->one($this->getConnection()));
    }

    public function testManyDuplicateParameters(): void
    {
        $values = [];
        for ($i = 0; $i < 5000; ++$i) {
            $values[':param(' . $i . ')'] = 1;
        }
        $sql = '1 IN (' . implode(',', array_keys($values)) . ')';
        $query = (new Query())->select([
            new Expression($sql, $values),
            new Expression($sql, array_fill_keys(array_keys($values), 2)),
        ]);
        list($sql, $params) = $this->getConnection()->getQueryBuilder()->build($query);
        $this->assertCount(10000, $params);
        $this->assertStringContainsString(array_key_last($params) . ')', $sql);
    }

    public function testOverriddenBuildExpression(): void
    {
        $builder = new class($this->getConnection()) extends \yii\db\sqlite\QueryBuilder {
            public function buildExpression(ExpressionInterface $expression, &$params = [])
            {
                return parent::buildExpression($expression, $params) . ' + 1';
            }
        };

        $id = new Expression('id');
        $query = (new Query())->select($id)->from('item')->groupBy([$id])->orderBy([$id]);

        $this->assertSame('SELECT id + 1 FROM `item` GROUP BY id + 1 ORDER BY id + 1', $builder->build($query)[0]);
    }
}
