<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use JsonSerializable;

/**
 * Lightweight resource whose JSON form is an ID and a flag, the cheapest object a REST action can return.
 */
final class StatusResource implements JsonSerializable
{
    public function __construct(private readonly int $id)
    {
    }

    /**
     * @return array{id: int, active: bool} JSON form of the resource.
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'active' => $this->id % 2 === 0,
        ];
    }
}
