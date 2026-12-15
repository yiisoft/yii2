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
 * Customer whose extra fields fail when they are exported: a relation to a missing table, a getter that throws and a
 * name that is not a property.
 *
 * @property-read ToArrayMissingTableModel|null $missingTable
 * @property-read int $quotient
 */
class ToArrayExpandCustomer extends Customer
{
    public function extraFields()
    {
        return ['missingTable', 'quotient', 'unknown'];
    }

    public function getMissingTable()
    {
        return $this->hasOne(ToArrayMissingTableModel::class, ['id' => 'id']);
    }

    public function getQuotient(): int
    {
        throw new DivisionByZeroError('Getter errored.');
    }
}
