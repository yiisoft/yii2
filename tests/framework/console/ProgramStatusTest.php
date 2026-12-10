<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console;

use Yii;
use yii\console\ProgramStatus;
use yiiunit\framework\console\stubs\FakeStatusController;
use yiiunit\TestCase;

/**
 * @group console
 */
class ProgramStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication();
    }

    /**
     * A controller whose reports always reach the stream, whatever the terminal is.
     *
     * @param bool $programStatus the value of the [[Controller::$programStatus]] property.
     * @return FakeStatusController the controller.
     */
    private function reportingController($programStatus = true)
    {
        $controller = new FakeStatusController('status', Yii::$app);
        $controller->programStatus = $programStatus;

        return $controller;
    }

    public function testReportWritesTheProgramStatusSequence()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $this->assertTrue($status->working('migrating'));
        $this->assertSame("\033]7501;working;migrating\x07", $controller->written);
    }

    public function testReportIsASingleLineEvenWhenTheMessageIsNot()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->working("applying\nm123\\456");

        $this->assertStringNotContainsString("\n", $controller->written);
        $this->assertStringContainsString('applying m123', $controller->written);
    }

    public function testReportEscapesTheSequenceTerminators()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->working("a;b\x1b]0;c\x07");

        $this->assertSame("\033]7501;working;a\\;b\\e]0\\;c\\a\x07", $controller->written);
    }

    public function testRepeatedReportOfTheSameStateIsWrittenOnce()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $this->assertTrue($status->working('applying m1'));
        $this->assertFalse($status->working('applying m1'));
        $this->assertTrue($status->working('applying m2'));

        $this->assertSame(2, substr_count($controller->written, "\033]7501;"));
    }

    public function testEachStateHasItsOwnReport()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->blocked('waiting');
        $status->working('applying m1');
        $status->done('m1 applied');

        $this->assertStringContainsString("\033]7501;blocked;waiting\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;working;applying m1\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;done;m1 applied\x07", $controller->written);
    }

    public function testErrorStateIsReported()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->error('migration m1 failed');

        $this->assertSame("\033]7501;error;migration m1 failed\x07", $controller->written);
    }

    public function testUnknownStateIsReportedAsWorking()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->report('nonsense', 'step');

        $this->assertSame("\033]7501;working;step\x07", $controller->written);
    }

    public function testResetAllowsTheSameReportAgain()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->working('applying m1');
        $status->reset();

        $this->assertTrue($status->working('applying m1'));
        $this->assertSame(2, substr_count($controller->written, "\033]7501;"));
    }

    public function testNoReportWhenProgramStatusIsDisabled()
    {
        $controller = $this->reportingController(false);
        $status = new ProgramStatus($controller);

        $this->assertFalse($status->working('migrating'));
        $this->assertSame('', $controller->written);
    }

    public function testNoReportWhenColorIsDisabled()
    {
        $controller = $this->reportingController();
        $controller->color = false;
        $status = new ProgramStatus($controller);

        // `--color=0` alone must already stop the reports, so that a run asking for plain output
        // writes nothing beyond what it wrote before.
        $this->assertFalse($status->isEnabled());
        $this->assertFalse($status->working('migrating'));
        $this->assertSame('', $controller->written);
    }

    public function testProgramStatusIsEnabledByDefault()
    {
        $controller = $this->reportingController();

        $this->assertTrue($controller->hasProgramStatus());
        $this->assertInstanceOf(ProgramStatus::class, $controller->getStatusReporter());
        $this->assertSame($controller->getStatusReporter(), $controller->getStatusReporter());
    }

    public function testProgramStatusIsAnOption()
    {
        $controller = $this->reportingController();

        $this->assertContains('programStatus', $controller->options('index'));
    }

    public function testOptOutPassedAsZeroStringDisablesReports()
    {
        // `--program-status=0` reaches the controller as the string `'0'`.
        $controller = $this->reportingController('0');

        $this->assertFalse($controller->hasProgramStatus());
        $this->assertFalse((new ProgramStatus($controller))->isEnabled());
    }

    public function testFailingActionIsReportedAsError()
    {
        $controller = $this->reportingController();

        try {
            $controller->runAction('fail', []);
            $this->fail('the action should have thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString("\033]7501;error;RuntimeException\x07", $controller->written);
        }
    }
}
