<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\db;

use yii\base\InvalidConfigException;
use yii\db\ArrayExpression;
use yii\db\Query;
use yiiunit\TestCase;

/**
 * @covers \yii\db\ArrayExpression
 */
class ArrayExpressionTest extends TestCase
{
    public function testConstructorWithArray()
    {
        $expression = new ArrayExpression([1, 2, 3]);

        $this->assertSame([1, 2, 3], $expression->getValue());
        $this->assertNull($expression->getType());
        $this->assertSame(1, $expression->getDimension());
    }

    public function testConstructorWithType()
    {
        $expression = new ArrayExpression([1, 2], 'integer');

        $this->assertSame('integer', $expression->getType());
    }

    public function testConstructorWithDimension()
    {
        $expression = new ArrayExpression([[1, 2], [3, 4]], 'integer', 2);

        $this->assertSame(2, $expression->getDimension());
    }

    public function testConstructorUnwrapsNestedArrayExpression()
    {
        $inner = new ArrayExpression([1, 2, 3], 'integer');
        $outer = new ArrayExpression($inner, 'text', 2);

        $this->assertSame([1, 2, 3], $outer->getValue());
        $this->assertSame('text', $outer->getType());
        $this->assertSame(2, $outer->getDimension());
    }

    public function testConstructorWithQueryInterface()
    {
        $query = new Query();
        $expression = new ArrayExpression($query);

        $this->assertSame($query, $expression->getValue());
    }

    public function testConstructorWithScalarValue()
    {
        $expression = new ArrayExpression('scalar');

        $this->assertSame('scalar', $expression->getValue());
    }

    public function testConstructorWithNull()
    {
        $expression = new ArrayExpression(null);

        $this->assertNull($expression->getValue());
    }

    public function testOffsetExists()
    {
        $expression = new ArrayExpression(['a' => 1, 'b' => 2]);

        $this->assertTrue(isset($expression['a']));
        $this->assertTrue(isset($expression['b']));
        $this->assertFalse(isset($expression['c']));
    }

    public function testOffsetExistsNumeric()
    {
        $expression = new ArrayExpression([10, 20, 30]);

        $this->assertTrue(isset($expression[0]));
        $this->assertTrue(isset($expression[2]));
        $this->assertFalse(isset($expression[3]));
    }

    public function testOffsetGet()
    {
        $expression = new ArrayExpression(['x' => 'foo', 'y' => 'bar']);

        $this->assertSame('foo', $expression['x']);
        $this->assertSame('bar', $expression['y']);
    }

    public function testOffsetGetNumeric()
    {
        $expression = new ArrayExpression([10, 20, 30]);

        $this->assertSame(10, $expression[0]);
        $this->assertSame(30, $expression[2]);
    }

    public function testOffsetSet()
    {
        $expression = new ArrayExpression([1, 2, 3]);

        $expression[1] = 99;
        $this->assertSame(99, $expression[1]);
    }

    public function testOffsetSetWithStringKey()
    {
        $expression = new ArrayExpression(['a' => 1]);

        $expression['b'] = 2;
        $this->assertSame(2, $expression['b']);
    }

    public function testOffsetSetWithNullKey()
    {
        $expression = new ArrayExpression(['a' => 1]);

        $expression[] = 2;

        $this->assertCount(2, $expression);
        $this->assertSame(2, $expression[0]);
        $this->assertSame(['a' => 1, 0 => 2], $expression->getValue());
    }

    public function testOffsetSetWithNullKeyAppendsConsecutively()
    {
        $expression = new ArrayExpression([1, 2]);

        $expression[] = 3;
        $expression[] = 4;

        $this->assertCount(4, $expression);
        $this->assertSame([1, 2, 3, 4], $expression->getValue());
    }

    public function testOffsetUnset()
    {
        $expression = new ArrayExpression(['a' => 1, 'b' => 2, 'c' => 3]);

        unset($expression['b']);
        $this->assertFalse(isset($expression['b']));
        $this->assertCount(2, $expression);
    }

    public function testCount()
    {
        $this->assertCount(0, (new ArrayExpression([])));
        $this->assertCount(3, (new ArrayExpression([1, 2, 3])));
        $this->assertCount(1, (new ArrayExpression(['only'])));
    }

    public function testCountable()
    {
        $expression = new ArrayExpression([1, 2, 3, 4]);

        $this->assertCount(4, $expression);
    }

    public function testGetIteratorWithArray()
    {
        $expression = new ArrayExpression([10, 20, 30]);

        $result = [];
        foreach ($expression as $key => $value) {
            $result[$key] = $value;
        }

        $this->assertSame([10, 20, 30], $result);
    }

    public function testGetIteratorReturnsArrayIterator()
    {
        $expression = new ArrayExpression([1, 2]);

        $this->assertInstanceOf(\ArrayIterator::class, $expression->getIterator());
    }

    public function testGetIteratorWithNullValue()
    {
        $expression = new ArrayExpression(null);

        $result = [];
        foreach ($expression as $value) {
            $result[] = $value;
        }

        $this->assertSame([], $result);
    }

    public function testGetIteratorThrowsOnQueryInterface()
    {
        $expression = new ArrayExpression(new Query());

        $this->expectException(InvalidConfigException::class);
        $expression->getIterator();
    }

    public function testGetIteratorWithAssociativeArray()
    {
        $expression = new ArrayExpression(['name' => 'John', 'age' => 30]);

        $result = [];
        foreach ($expression as $key => $value) {
            $result[$key] = $value;
        }

        $this->assertSame(['name' => 'John', 'age' => 30], $result);
    }

    public function testGetIteratorWithEmptyArray()
    {
        $expression = new ArrayExpression([]);
        $iterator = $expression->getIterator();

        $this->assertInstanceOf(\ArrayIterator::class, $iterator);
        $this->assertSame(0, $iterator->count());
    }


    public function testOffsetSetOverwritesExistingValue()
    {
        $expression = new ArrayExpression(['a' => 'old']);

        $expression['a'] = 'new';
        $this->assertSame('new', $expression['a']);
        $this->assertCount(1, $expression);
    }

    public function testMutationsReflectInCount()
    {
        $expression = new ArrayExpression([1, 2]);

        $this->assertCount(2, $expression);
        $expression[] = 3;
        $this->assertCount(3, $expression);
        unset($expression[0]);
        $this->assertCount(2, $expression);
    }

    public function testMutationsReflectInIteration()
    {
        $expression = new ArrayExpression([1, 2, 3]);

        $expression[1] = 99;
        unset($expression[2]);

        $result = [];
        foreach ($expression as $value) {
            $result[] = $value;
        }

        $this->assertSame([1, 99], $result);
    }

    public function testNestedArrayExpressionUnwrapDoesNotAffectOriginal()
    {
        $inner = new ArrayExpression([1, 2, 3]);
        $outer = new ArrayExpression($inner);

        $outer[] = 4;
        $this->assertCount(3, $inner);
        $this->assertCount(4, $outer);
    }
}
