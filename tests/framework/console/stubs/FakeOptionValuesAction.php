<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\base\Action;

/**
 * Class-based action stub that returns the option values its controller reports for the action ID.
 */
class FakeOptionValuesAction extends Action
{
    public function run(): array
    {
        return $this->controller->getOptionValues($this->id);
    }
}
