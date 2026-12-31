<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\base;

use Yii;
use yii\base\Controller;
use yii\base\InlineAction;
use yiiunit\TestCase;

/**
 * @group base
 */
class ControllerTest extends TestCase
{
    public static $actionRuns = [];

    public function testRunAction(): void
    {
        $this->mockApplication();

        static::$actionRuns = [];
        $controller = new TestController('test-controller', Yii::$app);
        $this->assertNull($controller->action);
        $result = $controller->runAction('test1');
        $this->assertEquals('test1', $result);
        $this->assertEquals([
            'test-controller/test1',
        ], static::$actionRuns);
        $this->assertNotNull($controller->action);
        $this->assertEquals('test1', $controller->action->id);
        $this->assertEquals('test-controller/test1', $controller->action->uniqueId);

        $result = $controller->runAction('test2');
        $this->assertEquals('test2', $result);
        $this->assertEquals([
            'test-controller/test1',
            'test-controller/test2',
        ], static::$actionRuns);
        $this->assertNotNull($controller->action);
        $this->assertEquals('test1', $controller->action->id);
        $this->assertEquals('test-controller/test1', $controller->action->uniqueId);
    }

    /**
     * @dataProvider createInlineActionProvider
     * @param string $controllerClass
     * @param string $actionId
     * @param string|null $expectedActionMethod
     */
    public function testCreateInlineAction(string $controllerClass, string $actionId, ?string $expectedActionMethod): void
    {
        $this->mockApplication();
        /** @var Controller $controller */
        $controller = new $controllerClass('test-controller', Yii::$app);

        /** @var InlineAction|null $action */
        $action = $controller->createAction($actionId);
        $actionMethod = $action !== null ? $action->actionMethod : null;

        $this->assertEquals($expectedActionMethod, $actionMethod);
    }

    public static function createInlineActionProvider(): array
    {
        return [
            ['\yiiunit\framework\base\TestController', 'non-existent-id', null],
            ['\yiiunit\framework\base\TestController', 'a', 'actionA'],
            ['\yiiunit\framework\base\TestController', '9', 'action9'],
            ['\yiiunit\framework\base\TestController', 'test3', 'actionTest3'],
            ['\yiiunit\framework\base\TestController', 'test-test', 'actionTestTest'],
            ['\yiiunit\framework\base\Test1Controller', 'test_test', 'actionTest_test'],
            ['\yiiunit\framework\base\Test1Controller', 'test_1', 'actionTest_1'],
            ['\yiiunit\framework\base\Test1Controller', 'test-test_test_2', 'actionTestTest_test_2'],
            ['\yiiunit\framework\base\TestController', 'test-3', null],
            ['\yiiunit\framework\base\Test1Controller', 'test-_1', null],
            ['\yiiunit\framework\base\Test1Controller', 'test-test-_test_2', null],
            ['\yiiunit\framework\base\TestController', '-test1', null],
            ['\yiiunit\framework\base\TestController', 'test1-', null],
            ['\yiiunit\framework\base\TestController', 'test--test', null],
            ['\yiiunit\framework\base\TestController', 'test1.', null],
            ['\yiiunit\framework\base\TestController', 'te^st-test', null],
            ['\yiiunit\framework\base\TestController', '!', null],
            ['\yiiunit\framework\base\TestController', 'test\\1', null],
            ['\yiiunit\framework\base\TestController', 'test1]', null],
        ];
    }
}

/**
 * @phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps
 */
class TestController extends Controller
{
    public function actionTest1()
    {
        ControllerTest::$actionRuns[] = $this->action->uniqueId;
        return 'test1';
    }

    public function actionTest2()
    {
        ControllerTest::$actionRuns[] = $this->action->uniqueId;
        return 'test2';
    }

    public function actionA()
    {
    }

    public function action9()
    {
    }

    public function actionTest3()
    {
    }

    public function actionTestTest()
    {
    }

    public function actionTest_test()
    {
    }
}

/**
 * @phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps
 */
class Test1Controller extends Controller
{
    public function actionTest_1()
    {
    }

    public function actionTest_test()
    {
    }

    public function actionTestTest_test_2()
    {
    }
}
