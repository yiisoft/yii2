<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\sqlite;

use yii\db\Expression;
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

    public function testUnionOrderByRenamedSelectedExpression(): void
    {
        $offset = new Expression('id + :n', [':n' => 1]);
        $query = (new Query())->select([new Expression('id * :n', [':n' => 2]), 'shifted' => $offset])->from('item')
            ->union((new Query())->select(['id', new Expression('0')])->from('item')->orderBy([$offset]));

        $this->assertEquals([0, 0, 0, 0, 0, 2, 3, 4, 5, 6], array_column($query->all($this->getConnection()), 'shifted'));
    }
}
