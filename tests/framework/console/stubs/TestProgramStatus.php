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
 * Status reporter subclass used by tests where `STDOUT` is not an interactive terminal.
 */
class TestProgramStatus extends ProgramStatus
{
    /**
     * @var Controller the controller whose output stream captures the written reports.
     */
    private $_targetController;


    /**
     * Creates a test status reporter for a console controller.
     *
     * @param Controller $controller the controller that captures written reports.
     */
    public function __construct($controller)
    {
        parent::__construct($controller);
        $this->_targetController = $controller;
    }

    /**
     * Checks whether reporting is enabled for tests.
     *
     * @return bool whether reporting is enabled under the controller's options.
     */
    public function isEnabled()
    {
        return $this->_targetController->hasProgramStatus()
            && ($this->_targetController->color === null || (bool) $this->_targetController->color)
            && $this->_targetController->interactive;
    }

    /**
     * Writes the raw sequence via the test controller's buffered `stdout()`.
     *
     * @param string $sequence the complete OSC 7501 escape sequence.
     * @return int|bool number of bytes written, or `false` on failure.
     */
    protected function write($sequence)
    {
        return $this->_targetController->stdout($sequence);
    }
}
