<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\db\sqlite;

use PHPUnit\Framework\Attributes\Group;
use yii\db\Exception;
use yii\db\Expression;
use yii\db\Query;
use yiiunit\base\db\BaseQuery;

/**
 * Unit test for {@see \yii\db\Query} with SQLite driver.
 */
#[Group('db')]
#[Group('sqlite')]
#[Group('query')]
final class QueryTest extends BaseQuery
{
    protected $driverName = 'sqlite';

    /**
     * SQLite rejects `HAVING` on non-aggregate queries instead of treating the result as a single group.
     */
    public function testCountHavingWithoutGroupBy(): void
    {
        $db = $this->getConnection();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage(
            'HAVING clause on a non-aggregate query',
        );

        (new Query())
            ->from('customer')
            ->having(['status' => 2])
            ->count('*', $db);
    }

    public function testLimitOffsetExecution(): void
    {
        $db = $this->getConnection();

        $rows = (new Query())
            ->select(['id', 'name'])
            ->from('customer')
            ->orderBy(['id' => SORT_ASC])
            ->limit(1)
            ->offset(1)
            ->all($db);

        self::assertCount(
            1,
            $rows,
            "LIMIT '1' OFFSET '1' should return exactly one row.",
        );
        self::assertSame(
            '2',
            $rows[0]['id'],
            "OFFSET '1' should skip the first row and start at 'id=2'.",
        );
        self::assertSame(
            'user2',
            $rows[0]['name'],
            "Row at OFFSET '1' should correspond to 'user2'.",
        );
    }

    public function testOffsetExecution(): void
    {
        $db = $this->getConnection();

        $rows = (new Query())
            ->select(['id'])
            ->from('customer')
            ->orderBy(['id' => SORT_ASC])
            ->offset(1)
            ->column($db);

        self::assertSame(
            ['2', '3'],
            $rows,
            "OFFSET '1' without LIMIT should return remaining rows starting at 'id=2'.",
        );
    }

    public function testLimitExecution(): void
    {
        $db = $this->getConnection();

        $rows = (new Query())
            ->select(['id'])
            ->from('customer')
            ->orderBy(['id' => SORT_ASC])
            ->limit(2)
            ->column($db);

        self::assertSame(
            ['1', '2'],
            $rows,
            "LIMIT '2' without OFFSET should return the first two rows.",
        );
    }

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

    public function testUnionOrderByRepeatedParameter(): void
    {
        $column = new Expression('id + :n', [':n' => 1]);
        $member = (new Query())->select('id')->from('item')->orderBy([$column]);
        $query = (new Query())->select($column)->from('item')->union($member);

        self::assertEquals(
            [1, 2, 3, 4, 5, 6],
            $query->column($this->getConnection()),
            'Parameter shared by the union member must be bound once.',
        );
    }
}
