<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Collects what a command writes, so a test can read the very bytes a terminal would receive.
 *
 * @extends Controller<\yii\base\Module>
 */
class FakeStatusController extends Controller
{
    use CapturesProgramStatus;

    /**
     * @var bool|null forces ANSI color, so that the reports do not depend on the terminal a test
     * happens to run on.
     */
    public $color = true;


    /**
     * {@inheritdoc}
     */
    public function actionIndex()
    {
    }

    /**
     * An action that fails, for testing that unlisted commands do not emit error reports.
     *
     * @throws \RuntimeException always.
     */
    public function actionFail()
    {
        throw new \RuntimeException('action failed');
    }

    /**
     * An outer action that catches an optional inner step's exception and succeeds.
     *
     * @return int exit code.
     */
    public function actionOuterCatchingOptional()
    {
        try {
            $this->runAction('fail');
        } catch (\RuntimeException $e) {
            return ExitCode::OK;
        }

        return ExitCode::UNSPECIFIED_ERROR;
    }
}
