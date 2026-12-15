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
        $this->assertSame("\033]7501;state=working:msg=bWlncmF0aW5n\x07", $controller->written);
    }

    public function testReportIsASingleLineEvenWhenTheMessageIsNot()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->working("applying\nm123\\456");

        // The newline collapses into the space that separates the two words; the backslash stays
        // where it was, right after `m123`, and the whole message goes base64.
        $this->assertStringNotContainsString("\n", $controller->written);
        $this->assertSame(
            "\033]7501;state=working:msg=" . base64_encode("applying m123\\456") . "\x07",
            $controller->written
        );
    }

    public function testControlCharactersDoNotReachTheMessage()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->working("a;b\x1b]0;c\x07");

        // The protocol discards a report whose message decodes to a control character, so the
        // escapes and the bell are collapsed to spaces and the trimmed spaces drop from the ends.
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('a;b ]0;c') . "\x07", $controller->written);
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

        $this->assertStringContainsString("\033]7501;state=blocked:msg=d2FpdGluZw==\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=working:msg=YXBwbHlpbmcgbTE=\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=done:msg=bTEgYXBwbGllZA==\x07", $controller->written);
    }

    public function testErrorStateIsReported()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->error('migration m1 failed');

        $this->assertSame("\033]7501;state=error:msg=bWlncmF0aW9uIG0xIGZhaWxlZA==\x07", $controller->written);
    }

    public function testUnknownStateIsReportedAsWorking()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        $status->report('nonsense', 'step');

        $this->assertSame("\033]7501;state=working:msg=c3RlcA==\x07", $controller->written);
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
            $this->assertStringContainsString("\033]7501;state=error:msg=UnVudGltZUV4Y2VwdGlvbg==\x07", $controller->written);
        }
    }
    public function testNoReportWhenNotInteractive()
    {
        $controller = $this->reportingController();
        $controller->interactive = false;
        $status = new ProgramStatus($controller);

        // A non-interactive run is driven by a script, so the reports stay out of its terminal.
        $this->assertFalse($status->isEnabled());
        $this->assertFalse($status->working('migrating'));
        $this->assertSame('', $controller->written);
    }

    public function testExitExceptionIsNotReportedAsError()
    {
        $controller = $this->reportingController();

        try {
            $controller->runAction('exit');
            $this->fail('the action should have thrown');
        } catch (\Throwable $e) {
            // A normal exit is not an error, so the terminal is not told about one.
            $this->assertInstanceOf(\yii\base\ExitException::class, $e);
            $this->assertStringNotContainsString('state=error', $controller->written);
        }
    }

    public function testPartialWriteIsNotCached()
    {
        $controller = $this->reportingController();
        $controller->stdoutLimit = 4;
        $status = new ProgramStatus($controller, true);

        $this->assertFalse($status->working('applying m1'));

        $controller->stdoutLimit = null;
        $controller->written = '';
        $this->assertTrue($status->working('applying m1'));
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('applying m1') . "\x07", $controller->written);
    }

    public function testC1ControlsAndInvalidUtf8AreSanitized()
    {
        $controller = $this->reportingController();
        $status = new ProgramStatus($controller, true);

        set_error_handler(static function ($severity, $message, $file, $line) {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $written = $status->working("a\xc2\x85b\xff\x80c");
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($written);
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('a bc') . "\x07", $controller->written);
    }

    public function testAnonymousExceptionUsesParentClassName()
    {
        $controller = $this->reportingController();

        try {
            $controller->runAction('fail-anonymous');
            $this->fail('the action should have thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString(
                "\033]7501;state=error:msg=" . base64_encode('RuntimeException') . "\x07",
                $controller->written
            );
            $this->assertStringNotContainsString('@anonymous', $controller->written);
        }
    }

    public function testMigrateToNoOpReportsDone()
    {
        $controller = new class ('migrate', Yii::$app) extends \yii\console\controllers\BaseMigrateController {
            public $written = '';
            public $migrationPath = '@yiiunit/runtime';
            private $_reporter;

            public function getStatusReporter()
            {
                if ($this->_reporter === null) {
                    $this->_reporter = new ProgramStatus($this, true);
                }

                return $this->_reporter;
            }

            /**
             * @return int
             */
            public function stdout($string)
            {
                $this->written .= $string;

                return strlen($string);
            }

            protected function getMigrationHistory($limit)
            {
                return ['m260101_000000_first' => 100];
            }

            protected function getNewMigrations()
            {
                return [];
            }

            protected function addMigrationHistory($version)
            {
            }

            protected function removeMigrationHistory($version)
            {
            }
        };

        $this->assertSame(0, $controller->actionTo('m260101_000000_first'));
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('nothing to migrate') . "\x07",
            $controller->written
        );

        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(0, $controller->actionTo(200));
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('nothing to migrate') . "\x07",
            $controller->written
        );
    }

    public function testAssetCompressCountExcludesSourceBundles()
    {
        $controller = new class ('asset', Yii::$app) extends \yii\console\controllers\AssetController {
            public $written = '';
            private $_reporter;

            public function getStatusReporter()
            {
                if ($this->_reporter === null) {
                    $this->_reporter = new ProgramStatus($this, true);
                }

                return $this->_reporter;
            }

            /**
             * @return int
             */
            public function stdout($string)
            {
                $this->written .= $string;

                return strlen($string);
            }

            protected function loadConfiguration($configFile)
            {
                $this->bundles = ['app\\MainAsset', 'app\\DepAsset'];
                $this->targets = ['all' => new \stdClass()];
            }

            protected function loadBundles($bundles)
            {
                return [];
            }

            protected function loadTargets($targets, $bundles)
            {
                $target = new \yii\web\AssetBundle();

                return ['all' => $target];
            }

            protected function buildTarget($target, $type, $bundles)
            {
            }

            protected function adjustDependency($targets, $bundles)
            {
                $targets['dep'] = new \yii\web\AssetBundle();

                return $targets;
            }

            protected function saveTargets($targets, $bundleFile)
            {
            }
        };

        $controller->actionCompress('unused-config.php', 'unused-bundle.php');
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('1 bundle compressed') . "\x07",
            $controller->written
        );
    }

    public function testMessageExtractCatalogueWriteFailureReportsError()
    {
        $baseDir = Yii::getAlias('@yiiunit/runtime') . DIRECTORY_SEPARATOR . 'msg_fail_' . uniqid();
        $srcDir = $baseDir . DIRECTORY_SEPARATOR . 'src';
        $msgDir = $baseDir . DIRECTORY_SEPARATOR . 'messages';
        \yii\helpers\FileHelper::createDirectory($srcDir);
        \yii\helpers\FileHelper::createDirectory($msgDir . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'app.php');
        file_put_contents($srcDir . DIRECTORY_SEPARATOR . 'Test.php', "<?php\nYii::t('app', 'Hello');\n");
        $configFile = $baseDir . DIRECTORY_SEPARATOR . 'config.php';
        file_put_contents($configFile, "<?php\nreturn " . \yii\helpers\VarDumper::export([
            'sourcePath' => $srcDir,
            'messagePath' => $msgDir,
            'languages' => ['en'],
            'translator' => ['Yii::t'],
            'format' => 'php',
            'overwrite' => true,
            'removeUnused' => false,
            'markUnused' => true,
            'sort' => false,
            'phpFileHeader' => '',
            'phpDocBlock' => '',
        ]) . ";\n");

        $controller = new class ('message', Yii::$app) extends \yii\console\controllers\MessageController {
            public $written = '';
            private $_reporter;

            public function getStatusReporter()
            {
                if ($this->_reporter === null) {
                    $this->_reporter = new ProgramStatus($this, true);
                }

                return $this->_reporter;
            }

            /**
             * @return int
             */
            public function stdout($string)
            {
                $this->written .= $string;

                return strlen($string);
            }

            protected function saveMessagesCategoryToPHP($messages, $fileName, $overwrite, $removeUnused, $sort, $category, $markUnused)
            {
                return \yii\console\ExitCode::UNSPECIFIED_ERROR;
            }
        };

        try {
            $exitCode = $controller->runAction('extract', [$configFile]);
            $this->assertSame(\yii\console\ExitCode::UNSPECIFIED_ERROR, $exitCode);
            $this->assertStringContainsString('state=error:', $controller->written);
            $this->assertStringNotContainsString('state=done:', $controller->written);
        } finally {
            \yii\helpers\FileHelper::removeDirectory($baseDir);
        }
    }
}
