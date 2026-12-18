<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\captcha;

use PHPUnit\Framework\Attributes\Group;
use yii\base\InvalidConfigException;
use yii\captcha\CaptchaAction;
use yii\captcha\CaptchaValidator;
use yii\validators\Validator;
use yiiunit\data\controllers\CaptchaController;
use yiiunit\framework\validators\ClientScriptDispatchTestTrait;
use yiiunit\TestCase;

/**
 * Unit tests for {@see CaptchaValidator} server-side validation and `clientScript` strategy dispatch.
 */
#[Group('captcha')]
#[Group('validators')]
final class CaptchaValidatorTest extends TestCase
{
    use ClientScriptDispatchTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockWebApplication(
            [
                'controllerMap' => [
                    'test' => CaptchaController::class,
                ],
                'components' => [
                    'session' => [
                        'class' => CaptchaTestSession::class,
                    ],
                ],
            ],
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->destroyApplication();
    }

    protected function createValidatorInstance(array $config = []): Validator
    {
        return new CaptchaValidator($config);
    }

    public function testInitSetsDefaultMessage(): void
    {
        self::assertSame(
            'The verification code is incorrect.',
            $this->createValidator()->message,
            'Default message must be set.',
        );
    }

    public function testInitPreservesCustomMessage(): void
    {
        self::assertSame(
            'Custom error',
            $this->createValidator(['message' => 'Custom error'])->message,
            'Custom message must not be replaced.',
        );
    }

    public function testValidateCorrectValue(): void
    {
        self::assertNull(
            $this->invokeMethod($this->createValidator(), 'validateValue', ['testme']),
            'Correct code must produce no error.',
        );
    }

    public function testValidateWrongValue(): void
    {
        $result = $this->invokeMethod($this->createValidator(), 'validateValue', ['wrong']);

        self::assertIsArray(
            $result,
            'Wrong code must produce an error.',
        );
        self::assertSame(
            'The verification code is incorrect.',
            $result[0],
            'Error must use the default message.',
        );
    }

    public function testValidateArrayValueReturnsError(): void
    {
        $result = $this->invokeMethod($this->createValidator(), 'validateValue', [['testme']]);

        self::assertIsArray(
            $result,
            'Array input must produce an error.',
        );
        self::assertSame(
            'The verification code is incorrect.',
            $result[0],
            'Error must use the default message.',
        );
    }

    public function testValidateCaseInsensitiveByDefault(): void
    {
        self::assertNull(
            $this->invokeMethod($this->createValidator(), 'validateValue', ['TESTME']),
            'Different letter case must be accepted by default.',
        );
    }

    public function testValidateCaseSensitiveRejectsWrongCase(): void
    {
        self::assertIsArray(
            $this->invokeMethod($this->createValidator(['caseSensitive' => true]), 'validateValue', ['TESTME']),
            'Different letter case must produce an error.',
        );
    }

    public function testValidateCaseSensitiveAcceptsCorrectCase(): void
    {
        self::assertNull(
            $this->invokeMethod($this->createValidator(['caseSensitive' => true]), 'validateValue', ['testme']),
            'Exact letter case must be accepted.',
        );
    }

    public function testCreateCaptchaActionReturnsAction(): void
    {
        self::assertInstanceOf(
            CaptchaAction::class,
            $this->createValidator()->createCaptchaAction(),
            'Route must resolve to the CAPTCHA action.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenCaptchaActionRouteIsInvalid(): void
    {
        $validator = $this->createValidator(['captchaAction' => 'invalid/route']);

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('Invalid CAPTCHA action ID: invalid/route');

        $validator->createCaptchaAction();
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createValidator(array $config = []): CaptchaValidator
    {
        return new CaptchaValidator(['captchaAction' => 'test/captcha', ...$config]);
    }
}
