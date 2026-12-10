<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\console\Controller;

/**
 * Collects what a command writes, so a test can read the very bytes a terminal would receive.
 *
 * @extends Controller<\yii\base\Module>
 */
class FakeStatusController extends Controller
{
    /**
     * @var bool|null the value of [[Controller::$programStatus]] to report under.
     */
    public $programStatus;
    /**
     * @var bool|null forces ANSI color, so that the reports do not depend on the terminal a test
     * happens to run on.
     */
    public $color = true;
    /**
     * @var string everything written to `STDOUT`.
     */
    public $written = '';

    /**
     * {@inheritdoc}
     */
    public function actionIndex()
    {
    }

    /**
     * {@inheritdoc}
     */
    public function stdout($string)
    {
        $this->written .= $string;

        return strlen($string);
    }
}
