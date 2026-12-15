<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\console\Controller;
use yii\console\ProgramStatus;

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
     * @var int|false|null simulates a partial or failed write when set.
     */
    public $stdoutLimit;
    /**
     * @var ProgramStatus|null the reporter, forced on because a test has no terminal.
     */
    private $_statusReporter;

    /**
     * {@inheritdoc}
     */
    public function actionIndex()
    {
    }

    /**
     * An action that fails, for testing the error report of a failing command.
     *
     * @throws \RuntimeException always.
     */
    public function actionFail()
    {
        throw new \RuntimeException('action failed');
    }

    /**
     * An action that asks to exit, for testing that a normal exit is not an error.
     *
     * @throws \yii\base\ExitException always.
     */
    public function actionExit()
    {
        throw new \yii\base\ExitException();
    }

    /**
     * An action that throws an anonymous exception, for testing path redaction.
     *
     * @throws \RuntimeException always.
     */
    public function actionFailAnonymous()
    {
        throw new class ('sensitive /tmp/secret/path') extends \RuntimeException {
        };
    }

    /**
     * {@inheritdoc}
     */
    public function stdout($string)
    {
        if ($this->stdoutLimit === false) {
            return false;
        }
        if (is_int($this->stdoutLimit)) {
            $this->written .= substr($string, 0, $this->stdoutLimit);

            return $this->stdoutLimit;
        }
        $this->written .= $string;

        return strlen($string);
    }

    /**
     * The test has no terminal, so the reporter is created already enabled to read what it writes.
     *
     * @return ProgramStatus the reporter.
     */
    public function getStatusReporter()
    {
        if ($this->_statusReporter === null) {
            $this->_statusReporter = new ProgramStatus($this, true);
        }

        return $this->_statusReporter;
    }
}
