<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\helpers;

use Yii;
use yii\helpers\FileHelper;
use yiiunit\TestCase;

/**
 * Unit test for the handling of Windows junctions in [[yii\helpers\FileHelper]].
 *
 * It is not a part of [[FileHelperTest]], because that one does not run on Windows.
 *
 * @see FileHelper
 * @group helpers
 */
class FileHelperJunctionTest extends TestCase
{
    /**
     * @var string test files path.
     */
    private $testFilePath = '';

    protected function setUp(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->markTestSkipped('Junctions only exist on MS Windows.');
        }

        parent::setUp();

        $this->testFilePath = str_replace('/', '\\', Yii::getAlias('@yiiunit/runtime')) . '\\junction' . uniqid();
        mkdir($this->testFilePath . '\\target', 0777, true);
        mkdir($this->testFilePath . '\\directory\\nested', 0777, true);
        file_put_contents($this->testFilePath . '\\target\\file', 'content');
        file_put_contents($this->testFilePath . '\\directory\\nested\\file', 'content');
        exec(sprintf('mklink /J "%1$s\\directory\\nested\\junction" "%1$s\\target"', $this->testFilePath), $output, $exitCode);
        $this->assertSame(0, $exitCode, 'mklink /J failed: ' . implode("\n", $output));
        $this->assertFileExists($this->testFilePath . '\\directory\\nested\\junction\\file');
    }

    protected function tearDown(): void
    {
        if ($this->testFilePath !== '') {
            exec(sprintf('rmdir /S /Q "%s"', $this->testFilePath));
        }

        parent::tearDown();
    }

    public function testRemoveDirectory(): void
    {
        $this->assertFileExists($this->testFilePath . '\\directory\\nested\\junction\\file');

        FileHelper::removeDirectory($this->testFilePath . '\\directory');

        $this->assertDirectoryDoesNotExist($this->testFilePath . '\\directory');
        $this->assertFileExists($this->testFilePath . '\\target\\file');
    }

    public function testRemoveDirectoryTraversingSymlinks(): void
    {
        FileHelper::removeDirectory($this->testFilePath . '\\directory', ['traverseSymlinks' => true]);

        $this->assertDirectoryDoesNotExist($this->testFilePath . '\\directory');
        $this->assertFileDoesNotExist($this->testFilePath . '\\target\\file');
        $this->assertDirectoryExists($this->testFilePath . '\\target');
    }

    public function testRemoveDirectoryWithBrokenJunction(): void
    {
        unlink($this->testFilePath . '\\target\\file');
        rmdir($this->testFilePath . '\\target');

        FileHelper::removeDirectory($this->testFilePath . '\\directory');

        $this->assertDirectoryDoesNotExist($this->testFilePath . '\\directory');
    }

    public function testRemoveDirectoryWithBrokenJunctionAsRoot(): void
    {
        unlink($this->testFilePath . '\\target\\file');
        rmdir($this->testFilePath . '\\target');
        $junction = $this->testFilePath . '\\directory\\nested\\junction';

        FileHelper::removeDirectory($junction);

        $this->assertFalse(is_dir($junction));
        $this->assertFalse(file_exists($junction));
        $this->assertFalse(@lstat($junction));
    }

    public function testRemoveDirectoryWithTrailingSeparatorOnJunction(): void
    {
        $junction = $this->testFilePath . '\\directory\\nested\\junction';

        FileHelper::removeDirectory($junction . '\\');

        $this->assertFalse(is_dir($junction));
        $this->assertFalse(@lstat($junction));
        $this->assertFileExists($this->testFilePath . '\\target\\file');
    }

    public function testUnlink(): void
    {
        $this->assertTrue(FileHelper::unlink($this->testFilePath . '\\directory\\nested\\junction'));

        $this->assertDirectoryDoesNotExist($this->testFilePath . '\\directory\\nested\\junction');
        $this->assertFileExists($this->testFilePath . '\\target\\file');
    }

    public function testUnlinkRegularFile(): void
    {
        $file = $this->testFilePath . '\\directory\\nested\\file';

        $this->assertTrue(FileHelper::unlink($file));
        $this->assertFileDoesNotExist($file);
    }

    public function testUnlinkBrokenJunction(): void
    {
        unlink($this->testFilePath . '\\target\\file');
        rmdir($this->testFilePath . '\\target');
        $junction = $this->testFilePath . '\\directory\\nested\\junction';

        $this->assertTrue(FileHelper::unlink($junction));
        $this->assertFalse(@lstat($junction));
    }

    public function testRemoveDirectoryEmptyPath(): void
    {
        FileHelper::removeDirectory('');

        $this->assertFileExists($this->testFilePath . '\\target\\file');
    }
}
