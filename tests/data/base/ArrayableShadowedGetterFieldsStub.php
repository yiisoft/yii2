<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\data\base;

use Error;
use yii\base\Model;

/**
 * Model whose fields are getters that share their name with a declared property which a read does not reach: a static
 * property and properties that are unset when the model is created.
 *
 * Relies on the trait as used by {@see Model}, so that reading those properties goes through the magic getter.
 */
class ArrayableShadowedGetterFieldsStub extends Model
{
    /**
     * @var int|null static property that shares its name with the field exported by {@see getRatio()}.
     */
    public static $ratio;
    /**
     * @var int|null static property that shares its name with the field exported by {@see getStored()}.
     */
    public static $stored;
    /**
     * @var Error|null error created by {@see storeError()} and thrown by {@see getStored()}.
     */
    public $storedError;
    /**
     * @var int|null property that is unset, so that {@see getQuotient()} provides its value.
     */
    public $quotient;
    /**
     * @var int typed property that is unset, so that {@see getLazy()} provides its value.
     */
    public int $lazy;
    /**
     * @var int typed property that is unset, so that {@see getErroring()} provides its value.
     */
    public int $erroring;
    /**
     * @var int typed property that is unset, so that {@see getMistyped()} provides its value.
     */
    public int $mistyped;
    /**
     * @var int number of times {@see getLazy()} was called.
     */
    public $lazyCalls = 0;

    public function init()
    {
        parent::init();

        unset($this->quotient, $this->lazy, $this->erroring, $this->mistyped);
    }

    public function fields()
    {
        return ['lazy'];
    }

    public function extraFields()
    {
        return ['ratio', 'stored', 'quotient', 'erroring', 'mistyped'];
    }

    public function getRatio(): int
    {
        return intdiv(1, 0);
    }

    /**
     * Creates the error at the depth of the caller, which is the depth of an error raised by `toArray()` itself.
     */
    public function storeError(): void
    {
        $this->storedError = new Error('Stored error.');
    }

    /**
     * Stores the error that PHP raises for a typed property of another object which is not initialized and which shares
     * its name with the field exported by {@see getStored()}.
     */
    public function storeUninitializedPropertyError(): void
    {
        $source = new class {
            public int $stored;
        };

        try {
            $source->stored;
        } catch (Error $e) {
            $this->storedError = $e;
        }
    }

    public function getStored(): int
    {
        throw $this->storedError;
    }

    public function getQuotient(): int
    {
        return intdiv(1, 0);
    }

    public function getLazy(): int
    {
        $this->lazyCalls++;

        return 42;
    }

    public function getErroring(): int
    {
        throw new Error('Getter errored.');
    }

    public function getMistyped(): string
    {
        return 'text';
    }
}
