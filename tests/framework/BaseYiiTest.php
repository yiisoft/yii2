<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework;

use Yii;
use yii\BaseYii;
use yii\di\Container;
use yii\log\Logger;
use yiiunit\data\base\Singer;
use yiiunit\TestCase;
use yiiunit\data\base\CallableClass;
use yiiunit\framework\di\stubs\FooBaz;
use yiiunit\framework\di\stubs\FooDependentSubclass;
use yiiunit\framework\di\stubs\Qux;

/**
 * @group base
 */
class BaseYiiTest extends TestCase
{
    public $aliases;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aliases = Yii::$aliases;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Yii::$aliases = $this->aliases;
    }

    public function testAlias(): void
    {
        $this->assertEquals(YII2_PATH, Yii::getAlias('@yii'));

        Yii::$aliases = [];
        $this->assertFalse(Yii::getAlias('@yii', false));

        Yii::setAlias('@yii', '/yii/framework');
        $this->assertEquals('/yii/framework', Yii::getAlias('@yii'));
        $this->assertEquals('/yii/framework/test/file', Yii::getAlias('@yii/test/file'));
        Yii::setAlias('@yii/gii', '/yii/gii');
        $this->assertEquals('/yii/framework', Yii::getAlias('@yii'));
        $this->assertEquals('/yii/framework/test/file', Yii::getAlias('@yii/test/file'));
        $this->assertEquals('/yii/gii', Yii::getAlias('@yii/gii'));
        $this->assertEquals('/yii/gii/file', Yii::getAlias('@yii/gii/file'));

        Yii::setAlias('@tii', '@yii/test');
        $this->assertEquals('/yii/framework/test', Yii::getAlias('@tii'));

        Yii::setAlias('@yii', null);
        $this->assertFalse(Yii::getAlias('@yii', false));
        $this->assertEquals('/yii/gii/file', Yii::getAlias('@yii/gii/file'));

        Yii::setAlias('@some/alias', '/www');
        $this->assertEquals('/www', Yii::getAlias('@some/alias'));
    }

    public function testGetVersion(): void
    {
        $this->assertTrue((bool) preg_match('~\d+\.\d+(?:\.\d+)?(?:-\w+)?~', Yii::getVersion()));
    }

    public function testPowered(): void
    {
        $this->assertStringContainsString('https://www.yiiframework.com/', Yii::powered());
    }

    public function testCreateObjectArray(): void
    {
        Yii::$container = new Container();

        $qux = Yii::createObject([
            '__class' => Qux::class,
            'a' => 42,
        ]);

        $this->assertSame(42, $qux->a);
    }

    public function testCreateObjectCallable(): void
    {
        Yii::$container = new Container();

        // Test passing in of normal params combined with DI params.
        // @phpstan-ignore argument.type (The DI container resolves the closure parameters, which cannot be described with the current type system)
        $this->assertTrue(Yii::createObject(function (Singer $singer, $a): bool {
            return $a === 'a';
        }, ['a']));


        $singer = new Singer();
        $singer->firstName = 'Bob';
        // @phpstan-ignore argument.type (The DI container resolves the closure parameters, which cannot be described with the current type system)
        $this->assertTrue(Yii::createObject(function (Singer $singer, $a): bool {
            return $singer->firstName === 'Bob';
        }, [$singer, 'a']));


        // @phpstan-ignore argument.type (The DI container resolves the closure parameters, which cannot be described with the current type system)
        $this->assertTrue(Yii::createObject(function (Singer $singer, $a = 3): bool {
            return $a === 3;
        }));

        $this->assertTrue(Yii::createObject(new CallableClass()));
    }

    public function testCreateObjectEmptyArrayException(): void
    {
        $this->expectException('yii\base\InvalidConfigException');
        $this->expectExceptionMessage('Object configuration must be an array containing a "class" or "__class" element.');

        Yii::createObject([]);
    }

    public function testCreateObjectInvalidConfigException(): void
    {
        $this->expectException('yii\base\InvalidConfigException');
        $this->expectExceptionMessage('Unsupported configuration type: ' . gettype(null));

        // @phpstan-ignore argument.type (We intentionally pass an invalid value here to test its processing)
        Yii::createObject(null);
    }

    public function testDi3CompatibilityCreateDependentObject(): void
    {
        $object = Yii::createObject([
            '__class' => FooBaz::class,
            'fooDependent' => ['__class' => FooDependentSubclass::class],
        ]);

        $this->assertInstanceOf(FooDependentSubclass::class, $object->fooDependent);
    }

    /**
     * @covers \yii\BaseYii::setLogger()
     * @covers \yii\BaseYii::getLogger()
     */
    public function testSetupLogger(): void
    {
        $logger = new Logger();
        BaseYii::setLogger($logger);

        $this->assertSame($logger, BaseYii::getLogger());

        BaseYii::setLogger(null);
        $defaultLogger = BaseYii::getLogger();
        $this->assertNotSame($logger, $defaultLogger);
    }

    /**
     * @covers \yii\BaseYii::info()
     * @covers \yii\BaseYii::warning()
     * @covers \yii\BaseYii::debug()
     * @covers \yii\BaseYii::error()
     * @covers \yii\BaseYii::beginProfile()
     * @covers \yii\BaseYii::endProfile()
     */
    public function testLog(): void
    {
        $logger = $this->createPartialMock(Logger::class, ['log']);

        BaseYii::setLogger($logger);

        /**
         * @link https://github.com/sebastianbergmann/phpunit/issues/5063
         */
        $matcher = $this->exactly(6);
        $logger
            ->expects($matcher)
            ->method('log')
            ->willReturnCallback(
                function (...$parameters) use ($matcher): void {
                    if ($matcher->getInvocationCount() === 1) {
                        $this->assertEquals('info message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_INFO, $parameters[1]);
                        $this->assertEquals('info category', $parameters[2]);
                    }

                    if ($matcher->getInvocationCount() === 2) {
                        $this->assertEquals('warning message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_WARNING, $parameters[1]);
                        $this->assertEquals('warning category', $parameters[2]);
                    }

                    if ($matcher->getInvocationCount() === 3) {
                        $this->assertEquals('trace message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_TRACE, $parameters[1]);
                        $this->assertEquals('trace category', $parameters[2]);
                    }

                    if ($matcher->getInvocationCount() === 4) {
                        $this->assertEquals('error message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_ERROR, $parameters[1]);
                        $this->assertEquals('error category', $parameters[2]);
                    }

                    if ($matcher->getInvocationCount() === 5) {
                        $this->assertEquals('beginProfile message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_PROFILE_BEGIN, $parameters[1]);
                        $this->assertEquals('beginProfile category', $parameters[2]);
                    }

                    if ($matcher->getInvocationCount() === 6) {
                        $this->assertEquals('endProfile message', $parameters[0]);
                        $this->assertEquals(Logger::LEVEL_PROFILE_END, $parameters[1]);
                        $this->assertEquals('endProfile category', $parameters[2]);
                    }
                },
            );

        BaseYii::info('info message', 'info category');
        BaseYii::warning('warning message', 'warning category');
        BaseYii::debug('trace message', 'trace category');
        BaseYii::error('error message', 'error category');
        BaseYii::beginProfile('beginProfile message', 'beginProfile category');
        BaseYii::endProfile('endProfile message', 'endProfile category');

        BaseYii::setLogger(null);
    }
}
