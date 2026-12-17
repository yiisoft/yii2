<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console\stubs;

use yii\console\ProgramStatus;

/**
 * Captures OSC 7501 status sequences and standard output on a test controller.
 */
trait CapturesProgramStatus
{
    /**
     * @var string everything written to `STDOUT`.
     */
    public $written = '';
    /**
     * @var int|false|null simulates a partial or failed write when set.
     */
    public $stdoutLimit;
    /**
     * @var ProgramStatus|null the reporter forced on because tests have no TTY.
     */
    private $_statusReporter;


    /**
     * Returns the test status reporter whose output is captured in [[written]].
     *
     * @return ProgramStatus the reporter.
     */
    public function getStatusReporter()
    {
        if ($this->_statusReporter === null) {
            $this->_statusReporter = new TestProgramStatus($this);
        }

        return $this->_statusReporter;
    }

    /**
     * Captures output instead of writing it to `STDOUT`.
     *
     * @param string $string the string to print.
     * @return int|bool number of bytes printed, or `false` on simulated failure.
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
}
