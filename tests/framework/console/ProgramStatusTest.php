<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\console;

use Yii;
use yii\base\ExitException;
use yii\console\controllers\AssetController;
use yii\console\controllers\BaseMigrateController;
use yii\console\controllers\FixtureController;
use yii\console\controllers\MessageController;
use yii\console\ExitCode;
use yii\console\ProgramStatus;
use yii\helpers\FileHelper;
use yii\helpers\VarDumper;
use yii\web\AssetBundle;
use yiiunit\framework\console\stubs\CapturesProgramStatus;
use yiiunit\framework\console\stubs\FakeStatusController;
use yiiunit\framework\console\stubs\TestProgramStatus;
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
     * @param bool|string $programStatus the value of the [[Controller::$programStatus]] property.
     * @return FakeStatusController the controller.
     */
    private function reportingController($programStatus = true)
    {
        $controller = new FakeStatusController('status', Yii::$app);
        $controller->programStatus = $programStatus;

        return $controller;
    }

    public function testReportWritesTheProgramStatusSequence(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $this->assertTrue($status->working('migrating'));
        $this->assertSame("\033]7501;state=working:msg=bWlncmF0aW5n\x07", $controller->written);
    }

    public function testRawConsoleWriteAvoidsAnsiResetsAndDeduplicates(): void
    {
        $root = dirname(__DIR__, 3);
        $script = <<<'PHP'
define('YII_ENABLE_ERROR_HANDLER', false);
define('YII_ENV', 'test');
require $argv[1] . '/vendor/autoload.php';
require $argv[1] . '/framework/Yii.php';
$app = new \yii\console\Application(['id' => 'test', 'basePath' => $argv[1] . '/tests']);
$controller = new \yii\console\Controller('status', $app);
$controller->color = true;
$controller->programStatus = true;
$status = new class($controller) extends \yii\console\ProgramStatus {
    public function isEnabled()
    {
        return true;
    }
};
$first = $status->working('migrating');
$second = $status->working('migrating');
exit(($first === true && $second === false) ? 0 : 1);
PHP;
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open([PHP_BINARY, '-r', $script, $root], $descriptors, $pipes);
        $this->assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $this->assertSame(0, $exitCode, $stderr);
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('migrating') . "\x07", $stdout);
    }

    public function testReportIsASingleLineEvenWhenTheMessageIsNot(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->working("applying\nm123\\456");

        // The newline collapses into the space that separates the two words; the backslash stays
        // where it was, right after `m123`, and the whole message goes base64.
        $this->assertStringNotContainsString("\n", $controller->written);
        $this->assertSame(
            "\033]7501;state=working:msg=" . base64_encode("applying m123\\456") . "\x07",
            $controller->written
        );
    }

    public function testControlCharactersDoNotReachTheMessage(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->working("a;b\x1b]0;c\x07");

        // The protocol discards a report whose message decodes to a control character, so the
        // escapes and the bell are collapsed to spaces and the trimmed spaces drop from the ends.
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('a;b ]0;c') . "\x07", $controller->written);
    }

    public function testRepeatedReportOfTheSameStateIsWrittenOnce(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $this->assertTrue($status->working('applying m1'));
        $this->assertFalse($status->working('applying m1'));
        $this->assertTrue($status->working('applying m2'));

        $this->assertSame(2, substr_count($controller->written, "\033]7501;"));
    }

    public function testEachStateHasItsOwnReport(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->blocked('waiting');
        $status->blocked();
        $status->working('applying m1');
        $status->idle();
        $status->idle('cancelled');
        $status->done('m1 applied');

        $this->assertStringContainsString("\033]7501;state=blocked:kind=permission:msg=d2FpdGluZw==\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=blocked:kind=permission\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=working:msg=YXBwbHlpbmcgbTE=\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=idle\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=idle:msg=" . base64_encode('cancelled') . "\x07", $controller->written);
        $this->assertStringContainsString("\033]7501;state=done:msg=bTEgYXBwbGllZA==\x07", $controller->written);
    }

    public function testErrorStateIsReported(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->error('migration m1 failed');

        $this->assertSame("\033]7501;state=error:msg=bWlncmF0aW9uIG0xIGZhaWxlZA==\x07", $controller->written);
    }

    public function testUnknownStateIsReportedAsWorking(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->report('nonsense', 'step');

        $this->assertSame("\033]7501;state=working:msg=c3RlcA==\x07", $controller->written);
    }

    public function testResetAllowsTheSameReportAgain(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

        $status->working('applying m1');
        $status->reset();

        $this->assertTrue($status->working('applying m1'));
        $this->assertSame(2, substr_count($controller->written, "\033]7501;"));
    }

    public function testNoReportWhenProgramStatusIsDisabled(): void
    {
        $controller = $this->reportingController(false);
        $status = new ProgramStatus($controller);

        $this->assertFalse($status->working('migrating'));
        $this->assertSame('', $controller->written);
    }

    public function testNoReportWhenColorIsDisabled(): void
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

    public function testProgramStatusIsEnabledByDefault(): void
    {
        $controller = $this->reportingController();

        $this->assertTrue($controller->hasProgramStatus());
        $this->assertInstanceOf(ProgramStatus::class, $controller->getStatusReporter());
        $this->assertSame($controller->getStatusReporter(), $controller->getStatusReporter());
    }

    public function testProgramStatusIsAnOption(): void
    {
        $controller = $this->reportingController();

        $this->assertContains('programStatus', $controller->options('index'));
    }

    public function testOptOutPassedAsZeroStringDisablesReports(): void
    {
        // `--program-status=0` reaches the controller as the string `'0'`.
        $controller = $this->reportingController('0');

        $this->assertFalse($controller->hasProgramStatus());
        $this->assertFalse((new ProgramStatus($controller))->isEnabled());
    }

    public function testNoReportWhenNotInteractive(): void
    {
        $controller = $this->reportingController();
        $controller->interactive = false;
        $status = new ProgramStatus($controller);

        // A non-interactive run is driven by a script, so the reports stay out of its terminal.
        $this->assertFalse($status->isEnabled());
        $this->assertFalse($status->working('migrating'));
        $this->assertSame('', $controller->written);
    }

    public function testUnlistedCommandDoesNotReportErrorEvenWhenCaughtByOuterAction(): void
    {
        $controller = $this->reportingController();

        try {
            $controller->runAction('fail', []);
            $this->fail('the action should have thrown');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('state=error', $controller->written);
        }

        $controller->written = '';
        $this->assertSame(ExitCode::OK, $controller->runAction('outer-catching-optional', []));
        $this->assertStringNotContainsString('state=error', $controller->written);
    }

    public function testScopedCommandErrorHandlingAndExitExceptions(): void
    {
        $makeAssetController = static function (callable $loadConfig) {
            return new class('asset', Yii::$app, $loadConfig) extends AssetController {
                use CapturesProgramStatus;

                /**
                 * @var callable
                 */
                private $_loadConfig;

                public function __construct($id, $module, callable $loadConfig)
                {
                    parent::__construct($id, $module);
                    $this->_loadConfig = $loadConfig;
                }

                protected function loadConfiguration($configFile)
                {
                    call_user_func($this->_loadConfig);
                }
            };
        };

        $runtimeController = $makeAssetController(static function () {
            throw new \RuntimeException('boom /secret/path');
        });
        try {
            $runtimeController->actionCompress('cfg.php', 'out.php');
            $this->fail('expected RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString(
                "\033]7501;state=error:msg=" . base64_encode('RuntimeException') . "\x07",
                $runtimeController->written
            );
            $this->assertStringNotContainsString('secret/path', $runtimeController->written);
        }

        $anonymousController = $makeAssetController(static function () {
            throw new class('sensitive /tmp/secret/path') extends \RuntimeException {
            };
        });
        try {
            $anonymousController->actionCompress('cfg.php', 'out.php');
            $this->fail('expected anonymous RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString(
                "\033]7501;state=error:msg=" . base64_encode('RuntimeException') . "\x07",
                $anonymousController->written
            );
            $this->assertStringNotContainsString('@anonymous', $anonymousController->written);
        }

        $zeroExitController = $makeAssetController(static function () {
            throw new ExitException(0);
        });
        try {
            $zeroExitController->actionCompress('cfg.php', 'out.php');
            $this->fail('expected ExitException(0)');
        } catch (ExitException $e) {
            $this->assertStringNotContainsString('state=error', $zeroExitController->written);
        }

        $nonzeroExitController = $makeAssetController(static function () {
            throw new ExitException(2);
        });
        try {
            $nonzeroExitController->actionCompress('cfg.php', 'out.php');
            $this->fail('expected ExitException(2)');
        } catch (ExitException $e) {
            $this->assertStringContainsString(
                "\033]7501;state=error:msg=" . base64_encode(ExitException::class) . "\x07",
                $nonzeroExitController->written
            );
        }
    }

    public function testPartialWriteIsNotCached(): void
    {
        $controller = $this->reportingController();
        $controller->stdoutLimit = 4;
        $status = new TestProgramStatus($controller);

        $this->assertFalse($status->working('applying m1'));

        $controller->stdoutLimit = null;
        $controller->written = '';
        $this->assertTrue($status->working('applying m1'));
        $this->assertSame("\033]7501;state=working:msg=" . base64_encode('applying m1') . "\x07", $controller->written);
    }

    public function testC1ControlsAndInvalidUtf8AreSanitized(): void
    {
        $controller = $this->reportingController();
        $status = new TestProgramStatus($controller);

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

    public function testMigrateToNoOpReportsDone(): void
    {
        $controller = new class('migrate', Yii::$app) extends BaseMigrateController {
            use CapturesProgramStatus;

            public $migrationPath = '@yiiunit/runtime';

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
        $this->assertSame(0, $controller->actionTo('200'));
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('nothing to migrate') . "\x07",
            $controller->written
        );
    }

    public function testMigrateEarlyReturnsAndDeclinedPrompts(): void
    {
        $controller = new class('migrate', Yii::$app) extends BaseMigrateController {
            use CapturesProgramStatus;

            public $migrationPath = '@yiiunit/runtime';
            /**
             * @var array
             */
            public $history = [];
            /**
             * @var array
             */
            public $newMigrations = [];
            /**
             * @var int|null
             */
            public $nameLimit;
            /**
             * @var bool
             */
            public $confirmResult = false;

            public function confirm($message, $default = false)
            {
                return $this->confirmResult;
            }

            protected function getMigrationHistory($limit)
            {
                return $this->history;
            }

            protected function getNewMigrations()
            {
                return $this->newMigrations;
            }

            protected function getMigrationNameLimit()
            {
                return $this->nameLimit;
            }

            protected function truncateDatabase()
            {
            }

            protected function addMigrationHistory($version)
            {
            }

            protected function removeMigrationHistory($version)
            {
            }
        };

        $this->assertSame(ExitCode::OK, $controller->actionDown());
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('no migrations to revert') . "\x07",
            $controller->written
        );

        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::OK, $controller->actionRedo());
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('no migrations to redo') . "\x07",
            $controller->written
        );

        $controller->newMigrations = ['m260101_000000_very_long_migration_name'];
        $controller->nameLimit = 10;
        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionUp());
        $this->assertStringContainsString(
            "\033]7501;state=error:msg=" . base64_encode('migration name too long') . "\x07",
            $controller->written
        );

        $controller->confirmResult = true;
        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $controller->actionFresh());
        $this->assertStringContainsString(
            "\033]7501;state=working:msg=" . base64_encode('dropping all tables') . "\x07",
            $controller->written
        );
        $this->assertStringContainsString(
            "\033]7501;state=error:msg=" . base64_encode('migration name too long') . "\x07",
            $controller->written
        );

        $controller->confirmResult = false;
        $controller->nameLimit = null;
        $controller->history = ['m260101_000000_first' => 100];

        foreach (['up', 'down', 'redo', 'fresh'] as $action) {
            $controller->written = '';
            $controller->getStatusReporter()->reset();
            $this->assertSame(ExitCode::OK, $controller->runAction($action));
            $this->assertStringContainsString('state=blocked:kind=permission:', $controller->written);
            $this->assertStringContainsString("\033]7501;state=idle\x07", $controller->written);
            $this->assertStringNotContainsString('state=done', $controller->written);
        }
    }

    public function testFixtureExcludedAndDeclinedPrompts(): void
    {
        $controller = new class('fixture', Yii::$app) extends FixtureController {
            use CapturesProgramStatus;

            public $globalFixtures = [];
            public $namespace = 'yiiunit\data\console\controllers\fixtures';

            public function confirm($message, $default = false)
            {
                return false;
            }
        };

        $this->assertSame(ExitCode::OK, $controller->actionLoad(['First', '-First', '-subdir/First']));
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('no fixtures to load') . "\x07",
            $controller->written
        );

        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::OK, $controller->actionUnload(['First', '-First', '-subdir/First']));
        $this->assertStringContainsString(
            "\033]7501;state=done:msg=" . base64_encode('no fixtures to unload') . "\x07",
            $controller->written
        );

        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::OK, $controller->actionLoad(['First']));
        $this->assertStringContainsString('state=blocked:kind=permission:', $controller->written);
        $this->assertStringContainsString("\033]7501;state=idle\x07", $controller->written);
        $this->assertStringNotContainsString('state=done', $controller->written);

        $controller->written = '';
        $controller->getStatusReporter()->reset();
        $this->assertSame(ExitCode::OK, $controller->actionUnload(['First']));
        $this->assertStringContainsString('state=blocked:kind=permission:', $controller->written);
        $this->assertStringContainsString("\033]7501;state=idle\x07", $controller->written);
        $this->assertStringNotContainsString('state=done', $controller->written);
    }

    public function testAssetCompressCountExcludesSourceBundles(): void
    {
        $controller = new class('asset', Yii::$app) extends AssetController {
            use CapturesProgramStatus;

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
                $target = new AssetBundle();

                return ['all' => $target];
            }

            protected function buildTarget($target, $type, $bundles)
            {
            }

            protected function adjustDependency($targets, $bundles)
            {
                $targets['dep'] = new AssetBundle();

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

    public function testMessageExtractCatalogueWriteFailureReportsError(): void
    {
        $baseDir = Yii::getAlias('@yiiunit/runtime') . DIRECTORY_SEPARATOR . 'msg_fail_' . uniqid();
        $srcDir = $baseDir . DIRECTORY_SEPARATOR . 'src';
        $msgDir = $baseDir . DIRECTORY_SEPARATOR . 'messages';
        FileHelper::createDirectory($srcDir);
        FileHelper::createDirectory($msgDir . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'app.php');
        file_put_contents($srcDir . DIRECTORY_SEPARATOR . 'Test.php', "<?php\nYii::t('app', 'Hello');\n");
        $configFile = $baseDir . DIRECTORY_SEPARATOR . 'config.php';
        file_put_contents($configFile, "<?php\nreturn " . VarDumper::export([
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

        $controller = new class('message', Yii::$app) extends MessageController {
            use CapturesProgramStatus;

            protected function saveMessagesCategoryToPHP($messages, $fileName, $overwrite, $removeUnused, $sort, $category, $markUnused)
            {
                return ExitCode::UNSPECIFIED_ERROR;
            }
        };

        try {
            $exitCode = $controller->runAction('extract', [$configFile]);
            $this->assertSame(ExitCode::UNSPECIFIED_ERROR, $exitCode);
            $this->assertStringContainsString('state=error:', $controller->written);
            $this->assertStringNotContainsString('state=done:', $controller->written);
        } finally {
            FileHelper::removeDirectory($baseDir);
        }
    }

    public function testMessageExtractAcceptsLegacyNullReturnFromSaveMessagesToPHP(): void
    {
        $baseDir = Yii::getAlias('@yiiunit/runtime') . DIRECTORY_SEPARATOR . 'msg_null_' . uniqid();
        $srcDir = $baseDir . DIRECTORY_SEPARATOR . 'src';
        $msgDir = $baseDir . DIRECTORY_SEPARATOR . 'messages';
        FileHelper::createDirectory($srcDir);
        FileHelper::createDirectory($msgDir);
        file_put_contents($srcDir . DIRECTORY_SEPARATOR . 'Test.php', "<?php\nYii::t('app', 'Hello');\n");
        $configFile = $baseDir . DIRECTORY_SEPARATOR . 'config.php';
        file_put_contents($configFile, "<?php\nreturn " . VarDumper::export([
            'sourcePath' => $srcDir,
            'messagePath' => $msgDir,
            'languages' => ['en', 'de'],
            'translator' => ['Yii::t'],
            'format' => 'php',
            'overwrite' => true,
            'removeUnused' => false,
            'markUnused' => true,
            'sort' => false,
            'phpFileHeader' => '',
            'phpDocBlock' => '',
        ]) . ";\n");

        $controller = new class('message', Yii::$app) extends MessageController {
            use CapturesProgramStatus;

            /**
             * @var string[]
             */
            public $savedDirs = [];

            /**
             * @return null
             */
            protected function saveMessagesToPHP($messages, $dirName, $overwrite, $removeUnused, $sort, $markUnused)
            {
                $this->savedDirs[] = basename($dirName);

                return null;
            }
        };

        try {
            $exitCode = (int) $controller->runAction('extract', [$configFile, 'programStatus' => '0']);
            $this->assertSame(ExitCode::OK, $exitCode);
            $this->assertSame(['en', 'de'], $controller->savedDirs);

            $controller->savedDirs = [];
            $controller->programStatus = null;
            $controller->written = '';
            $exitCode = (int) $controller->runAction('extract', [$configFile]);
            $this->assertSame(ExitCode::OK, $exitCode);
            $this->assertSame(['en', 'de'], $controller->savedDirs);
            $this->assertStringContainsString('state=done:', $controller->written);
            $this->assertStringNotContainsString('state=error:', $controller->written);
        } finally {
            FileHelper::removeDirectory($baseDir);
        }
    }

    public function testMessageConfigPreservesExistingOptionsAndExcludesProgramStatus(): void
    {
        $configFile = Yii::getAlias('@yiiunit/runtime') . DIRECTORY_SEPARATOR . 'msg_cfg_' . uniqid() . '.php';
        $controller = new class('message', Yii::$app) extends MessageController {
            use CapturesProgramStatus;
        };

        try {
            $exitCode = $controller->runAction('config', [$configFile]);
            $this->assertSame(ExitCode::OK, $exitCode);
            $config = require $configFile;
            $this->assertArrayHasKey('sourcePath', $config);
            $this->assertArrayHasKey('color', $config);
            $this->assertArrayHasKey('interactive', $config);
            $this->assertArrayHasKey('help', $config);
            $this->assertArrayHasKey('silentExitOnException', $config);
            $this->assertArrayNotHasKey('programStatus', $config);
        } finally {
            if (is_file($configFile)) {
                unlink($configFile);
            }
        }
    }
}
