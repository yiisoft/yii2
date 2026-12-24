<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\ar;

use DivisionByZeroError;

/**
 * Customer whose extra fields fail when they are exported: a relation to a missing table, a getter that throws, a
 * getter backed by a private property of the same name and a name that is not a property.
 *
 * @property-read ToArrayMissingTableModel|null $missingTable
 * @property-read int $quotient
 * @property-read int $ratio
 */
class ToArrayExpandCustomer extends Customer
{
    /**
     * @var int divisor read by {@see getRatio()}; it shares its name with the field that the getter exports.
     */
    private $ratio = 0;

    public function extraFields()
    {
        return ['missingTable', 'quotient', 'ratio', 'unknown'];
    }

    public function getMissingTable()
    {
        return $this->hasOne(ToArrayMissingTableModel::class, ['id' => 'id']);
    }

    public function getQuotient(): int
    {
        throw new DivisionByZeroError('Getter errored.');
    }

    public function getRatio(): int
    {
        return intdiv(1, $this->ratio);
    }
}
