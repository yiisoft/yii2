<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\base;

use DivisionByZeroError;
use RuntimeException;
use yii\base\Model;

/**
 * Model whose fields come from getters and from a callable, most of which fail.
 *
 * Relies on the trait as used by {@see Model}, so that its private property is read through the magic getter.
 *
 * @property-read string $computed
 * @property-read string $failing
 * @property-read string $erroring
 * @property-read int $quotient
 */
class ArrayableGetterFieldsStub extends Model
{
    /**
     * @var int number of times {@see getComputed()} was called.
     */
    public $computedCalls = 0;

    /**
     * @var int divisor read by {@see getQuotient()}; it shares its name with the field that the getter exports.
     */
    private $quotient = 0;

    public function fields()
    {
        return ['computed'];
    }

    public function extraFields()
    {
        return [
            'unknown',
            'failing',
            'erroring',
            'quotient',
            'callableErroring' => static function (): string {
                throw new DivisionByZeroError('Callable errored.');
            },
        ];
    }

    public function getComputed(): string
    {
        $this->computedCalls++;

        return 'computed';
    }

    public function getFailing(): string
    {
        throw new RuntimeException('Getter failed.');
    }

    public function getErroring(): string
    {
        throw new DivisionByZeroError('Getter errored.');
    }

    public function getQuotient(): int
    {
        return intdiv(1, $this->quotient);
    }
}
