<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\console;

use yii\helpers\Console;

/**
 * ProgramStatus reports what a long-running console command does to the terminal that runs it,
 * using the program status protocol (OSC 7501).
 *
 * Terminals that understand the protocol can then show whether the command still works or waits
 * for input, instead of leaving the user to guess whether an apparently idle prompt is a question:
 *
 * ```
 * $this->statusReporter->working('migrating');
 * ```
 *
 * Reports go to `STDOUT` only when it is an interactive terminal. Redirected and piped output is
 * left byte-for-byte unchanged, and so is the output of a run with `--interactive=0` or
 * `--color=0`. The states are reported for information only; a command keeps working when its
 * terminal does not understand them.
 *
 * @see https://control-codes.page/proposals/osc-7501/
 * @since 2.0.56
 */
class ProgramStatus
{
    /**
     * The command is idle, typically after the user declined a prompt.
     */
    const STATE_IDLE = 'idle';
    /**
     * The command works on a step.
     */
    const STATE_WORKING = 'working';
    /**
     * The command waits for the user, typically at a confirmation prompt.
     */
    const STATE_BLOCKED = 'blocked';
    /**
     * The command finished successfully.
     */
    const STATE_DONE = 'done';
    /**
     * The command ended in an error.
     */
    const STATE_ERROR = 'error';

    /**
     * @var Controller the controller whose `STDOUT` receives the reports.
     */
    private $_controller;
    /**
     * @var string|null the fingerprint of the last written report, so that a repeated report of the
     * same state and message is not written again.
     */
    private $_current;


    /**
     * Creates a status reporter for a console controller.
     *
     * @param Controller $controller the controller whose `STDOUT` receives the reports.
     */
    public function __construct($controller)
    {
        $this->_controller = $controller;
    }

    /**
     * Reports a state, unless the same state and message were already reported.
     *
     * @param string $state one of [[STATE_IDLE]], [[STATE_WORKING]], [[STATE_BLOCKED]], [[STATE_DONE]]
     * or [[STATE_ERROR]]. An unknown state is reported as [[STATE_WORKING]].
     * @param string $message a short, single-line description of the current step.
     * @return bool whether a report was written.
     */
    public function report($state, $message = '')
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $state = $this->normalizeState($state);
        $message = $this->normalizeMessage($message);

        $report = $state . ':' . $message;
        if ($report === $this->_current) {
            return false;
        }

        // The protocol body is `key=value` pairs joined by colons, `state` is required and `msg`
        // carries the base64 of a UTF-8 single-line message:
        // OSC 7501 ; state=working:msg=QnVpbGRpbmcgZG9jcw== BEL
        $payload = 'state=' . $state;
        if ($state === self::STATE_BLOCKED) {
            $payload .= ':kind=permission';
        }
        if ($message !== '') {
            $payload .= ':msg=' . base64_encode($message);
        }

        $sequence = "\033]7501;" . $payload . "\x07";
        $written = $this->write($sequence);
        if ($written !== strlen($sequence)) {
            return false;
        }
        $this->_current = $report;

        return true;
    }

    /**
     * Reports that the command is idle.
     *
     * @param string $message an optional short, single-line description.
     * @return bool whether a report was written.
     */
    public function idle($message = '')
    {
        return $this->report(self::STATE_IDLE, $message);
    }

    /**
     * Reports that the command works on the given step.
     *
     * @param string $message a short, single-line description of the step.
     * @return bool whether a report was written.
     */
    public function working($message = '')
    {
        return $this->report(self::STATE_WORKING, $message);
    }

    /**
     * Reports that the command waits for the user.
     *
     * @param string $message a short, single-line description of what the command waits for.
     * @return bool whether a report was written.
     */
    public function blocked($message = '')
    {
        return $this->report(self::STATE_BLOCKED, $message);
    }

    /**
     * Reports that the command finished successfully.
     *
     * @param string $message a short, single-line description of the finished work.
     * @return bool whether a report was written.
     */
    public function done($message = '')
    {
        return $this->report(self::STATE_DONE, $message);
    }

    /**
     * Reports that the command ended in an error.
     *
     * @param string $message a short, single-line description of the error.
     * @return bool whether a report was written.
     */
    public function error($message = '')
    {
        return $this->report(self::STATE_ERROR, $message);
    }

    /**
     * Forgets the last report, so that reporting the same state again writes it.
     *
     * This is what a command does when it starts a new unit of work that repeats the description
     * of the previous one.
     */
    public function reset()
    {
        $this->_current = null;
    }

    /**
     * Checks whether the reports reach an interactive terminal.
     *
     * @return bool whether the reports are written.
     */
    public function isEnabled()
    {
        // `--color=0` reaches this method as the string `'0'`, so the decision about it goes through
        // [[Controller::isColorEnabled()]], which reads it by truthiness.
        return $this->_controller->hasProgramStatus()
            && $this->_controller->isColorEnabled()
            // Non-interactive runs are driven by scripts rather than an interactive user,
            // so OSC reports are omitted (alongside `--program-status=0` and `--color=0`).
            && $this->_controller->interactive
            && Console::streamSupportsAnsiColors(\STDOUT)
            // The Windows path of `streamSupportsAnsiColors()` looks only at `ANSICON` and
            // `ConEmuANSI`, so the terminal check is what keeps reports out of redirected output
            // there.
            && stream_isatty(\STDOUT);
    }

    /**
     * Writes a raw OSC 7501 sequence to `STDOUT`.
     *
     * @param string $sequence the complete OSC 7501 escape sequence.
     * @return int|bool number of bytes written, or `false` on failure.
     */
    protected function write($sequence)
    {
        return Console::stdout($sequence);
    }

    /**
     * Normalizes a state to one of the known states.
     *
     * @param string $state the state to normalize.
     * @return string the normalized state.
     */
    private function normalizeState($state)
    {
        $known = [self::STATE_IDLE, self::STATE_WORKING, self::STATE_BLOCKED, self::STATE_DONE, self::STATE_ERROR];

        return in_array($state, $known, true) ? $state : self::STATE_WORKING;
    }

    /**
     * Normalizes a message to a single line without control characters.
     *
     * The protocol carries the message base64-encoded, but still rejects any message that decodes
     * to a control character, so the newlines of a pasted message are collapsed before encoding.
     *
     * @param string $message the message to normalize.
     * @return string the normalized message.
     */
    private function normalizeMessage($message)
    {
        $message = (string) $message;
        if (!mb_check_encoding($message, 'UTF-8')) {
            $previousSubstitute = mb_substitute_character();
            mb_substitute_character('none');
            $cleaned = mb_convert_encoding($message, 'UTF-8', 'UTF-8');
            mb_substitute_character($previousSubstitute);
            $message = is_string($cleaned) ? $cleaned : '';
        }
        $message = (string) preg_replace('/[\x00-\x1f\x7f\x{0080}-\x{009f}]+/u', ' ', $message);
        $message = trim((string) preg_replace('/\s+/u', ' ', $message));

        return mb_substr($message, 0, 120, 'UTF-8');
    }
}
