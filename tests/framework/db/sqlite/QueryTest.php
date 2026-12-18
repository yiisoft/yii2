<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\sqlite;

use yii\db\conditions\SimpleCondition;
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

    public function testUnionOrderBySelectedExpression(): void
    {
        $offset = new Expression('id + :offset', [':offset' => 1]);
        $query = (new Query())->select([$offset])->from('item')
            ->union((new Query())->select('id')->from('item')->orderBy([$offset]));

        $this->assertEquals([1, 2, 3, 4, 5, 6], $query->column($this->getConnection()));
    }

    public function testUnionOrderByConditionWithBoundOperand(): void
    {
        $condition = new SimpleCondition('id', '>', new Expression(':minimum', [':minimum' => 3]));
        $query = (new Query())->select([$condition])->from('item')
            ->union((new Query())->select(new Expression('2'))->orderBy([$condition]));

        $this->assertEquals([0, 1, 2], $query->column($this->getConnection()));
    }

    public function testUnionOrderByIntegerBoundAsText(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $order = new Expression('id + :n DESC', [':n' => new PdoValue(1, \PDO::PARAM_STR)]);
        $member = (new Query())->select(new Expression('id'))->from('item')
            ->where("typeof(:n) = 'text'", [':n' => '1'])->orderBy([$order]);
        $query = (new Query())->select($offset)->from('item')->union($member);

        $this->assertEquals([6, 5, 4, 3, 2, 1], $query->column($this->getConnection()));
    }

    public function testUnionOrderByRenamedSelectedExpression(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $query = (new Query())->select([new Expression('id * :n', [':n' => 2]), 'shifted' => $offset])->from('item')
            ->union((new Query())->select(['id', new Expression('0')])->from('item')->orderBy([$offset]));

        $this->assertEquals([0, 0, 0, 0, 0, 2, 3, 4, 5, 6], array_column($query->all($this->getConnection()), 'shifted'));
    }

    public function testUnionOrderByIntermediateExpression(): void
    {
        $selected = new Expression('id * :factor + :offset', [':factor' => 1, ':offset' => 2]);
        $order = new Expression('id * :factor + :offset DESC', ['offset' => 2, 'factor' => 1]);
        $query = (new Query())->select('id')->from('item')
            ->union((new Query())->select($selected)->from('item'))
            ->union((new Query())->select('id')->from('item')->orderBy([$order]));

        $this->assertEquals([7, 6, 5, 4, 3, 2, 1], $query->column($this->getConnection()));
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
        $member = (new Query())->select(new Expression('id + :n'))->from('item')
            ->params([':n' => 10])->orderBy([$offset]);
        $query = (new Query())->select($offset)->from('item')->union($member);

        $this->assertEquals([2, 3, 4, 5, 6, 11, 12, 13, 14, 15], $query->column($this->getConnection()));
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

    public function testUnionWithNullParameters(): void
    {
        $member = (new Query())->select('id')->from('item');
        $member->params = null;
        $query = (new Query())->select('id')->from('item')->union($member);

        $db = $this->getConnection();
        list($sql, $params) = $db->getQueryBuilder()->build($query, null);
        $this->assertCount(5, $db->createCommand($sql, $params)->queryColumn());
    }

    public function testUnionUsesPublicBuilderMethods(): void
    {
        $builder = new class($this->getConnection()) extends \yii\db\sqlite\QueryBuilder {
            public $calls = [];

            public function build($query, $params = [])
            {
                $this->calls[] = 'build';
                return parent::build($query, $params);
            }

            public function buildUnion($unions, &$params)
            {
                if ($unions) {
                    $this->calls[] = 'union';
                }
                return parent::buildUnion($unions, $params);
            }
        };

        $query = (new Query())->select([new Expression(':n', [':n' => 1]), new Expression(':n', [':n' => 2])])
            ->union((new Query())->select(['id', 'name'])->from('item'));
        $builder->build($query);
        $this->assertSame(['build', 'union', 'build'], $builder->calls);
    }

    public function testSameValueWithDifferentPdoTypes(): void
    {
        $query = (new Query())->select([
            'i' => new Expression('typeof(:n)', [':n' => new PdoValue(1, \PDO::PARAM_INT)]),
            's' => new Expression('typeof(:n)', [':n' => new PdoValue(1, \PDO::PARAM_STR)]),
        ]);

        $this->assertSame(['i' => 'integer', 's' => 'text'], $query->one($this->getConnection()));
    }

    public function testManyDuplicateParameters(): void
    {
        $values = [];
        for ($i = 0; $i < 5000; ++$i) {
            $values[':param' . $i] = 1;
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

    public function testNonAsciiParameterNames(): void
    {
        $query = (new Query())->select([
            'first' => new Expression(':n + :имя', [':n' => 1, ':имя' => 2]),
            'second' => new Expression(':n + :né + :имя', [':n' => 3, ':né' => 4, ':имя' => 5]),
        ]);

        $this->assertEquals(['first' => 3, 'second' => 12], $query->one($this->getConnection()));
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

    public function testUnionWithDisplacedParameter(): void
    {
        $outer = (new Query())->select(new Expression(':n', [':n' => 1]));
        $member = (new Query())->select(new Expression('id + :n', [':n' => 1]))->from('item')->params([':n' => 2]);

        $this->assertEquals([1, 2, 3, 4, 5, 6], $outer->union($member)->column($this->getConnection()));
    }
}
