<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\base\stub\module;

use yii\base\Controller;
use yiiunit\framework\base\ModuleTest;

/**
 * Controller whose ID ends with a digit, used by {@see ModuleTest} to verify controller ID validation.
 */
final class ModuleTest2Controller extends Controller
{
    public function actionIndex(): void
    {
        ModuleTest::$actionRuns[] = $this->action->uniqueId;
    }
}
