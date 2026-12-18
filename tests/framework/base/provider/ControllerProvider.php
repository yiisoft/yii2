<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\base\provider;

use yiiunit\framework\base\stub\controller\Test1Controller;
use yiiunit\framework\base\stub\controller\TestController;

/**
 * Data provider for {@see \yiiunit\framework\base\ControllerTest} test cases.
 *
 * Provides representative input/output pairs for the inline-action resolver of
 * {@see \yii\base\Controller::createAction()}, including action IDs it must reject.
 *
 * @author Wilmer Arambula <terabytesoftw@gmail.com>
 * @since 22.0
 */
final class ControllerProvider
{
    /**
     * @return array<int, array{class-string, string, string|null}>
     */
    public static function inlineAction(): array
    {
        return [
            [Test1Controller::class, 'test-_1', null],
            [Test1Controller::class, 'test-test-_test_2', null],
            [Test1Controller::class, 'test-test_test_2', 'actionTestTest_test_2'],
            [Test1Controller::class, 'test_1', 'actionTest_1'],
            [Test1Controller::class, 'test_test', 'actionTest_test'],
            [TestController::class, '!', null],
            [TestController::class, '-test1', null],
            [TestController::class, '9', 'action9'],
            [TestController::class, 'a', 'actionA'],
            [TestController::class, 'non-existent-id', null],
            [TestController::class, 'te^st-test', null],
            [TestController::class, 'test--test', null],
            [TestController::class, 'test-3', null],
            [TestController::class, 'test-test', 'actionTestTest'],
            [TestController::class, 'test1-', null],
            [TestController::class, 'test1.', null],
            [TestController::class, 'test1]', null],
            [TestController::class, 'test3', 'actionTest3'],
            [TestController::class, 'test\\1', null],
        ];
    }
}
