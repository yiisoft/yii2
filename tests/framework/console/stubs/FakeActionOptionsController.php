<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\console\Controller;

/**
 * Console controller stub that declares the `dryRun` option for some of its actions only.
 */
class FakeActionOptionsController extends Controller
{
    public bool $dryRun = false;

    public function actions(): array
    {
        return ['external' => FakeOptionValuesAction::class];
    }

    public function options($actionID)
    {
        $options = parent::options($actionID);

        return match ($actionID) {
            'deploy', 'external', '0' => [...$options, 'dryRun'],
            default => $options,
        };
    }

    public function actionIndex(): array
    {
        return $this->getOptionValues($this->action->id);
    }

    public function actionDeploy(): array
    {
        return $this->getOptionValues($this->action->id);
    }
}
