<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\captcha;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Yii;
use yii\base\InvalidConfigException;
use yii\captcha\CaptchaAction;
use yii\web\Controller;
use yiiunit\TestCase;

/**
 * Unit tests for {@see CaptchaAction} code generation, validation, hashing and image rendering.
 */
#[Group('captcha')]
final class CaptchaActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockWebApplication(
            [
                'controllerMap' => [
                    'test' => Controller::class,
                ],
                'components' => [
                    'session' => [
                        'class' => CaptchaTestSession::class,
                    ],
                ],
            ],
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function generateValidationHashProvider(): array
    {
        return [
            'single char' => ['a', ord('a')],
            'two chars' => ['ab', ord('a') + (ord('b') << 1)],
            'test' => ['test', ord('t') + (ord('e') << 1) + (ord('s') << 2) + (ord('t') << 3)],
        ];
    }

    public function testInitWithValidFontFile(): void
    {
        $action = $this->createAction();

        self::assertFileExists(
            $action->fontFile,
            'Default font file must exist.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenFontFileDoesNotExist(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('The font file does not exist: /nonexistent/font.ttf');

        $this->createAction(['fontFile' => '/nonexistent/font.ttf']);
    }

    #[DataProvider('generateValidationHashProvider')]
    public function testGenerateValidationHash(string $code, int $expectedHash): void
    {
        $action = $this->createAction();

        self::assertSame(
            $expectedHash,
            $action->generateValidationHash($code),
            'Hash must sum the character codes shifted by their position.',
        );
    }

    public function testGenerateValidationHashIsDeterministic(): void
    {
        $action = $this->createAction();

        self::assertSame(
            $action->generateValidationHash('hello'),
            $action->generateValidationHash('hello'),
            'Same code must produce the same hash.',
        );
    }

    public function testGenerateValidationHashDifferentStringsDifferentHashes(): void
    {
        $action = $this->createAction();

        self::assertNotSame(
            $action->generateValidationHash('abc'),
            $action->generateValidationHash('xyz'),
            'Different codes must produce different hashes.',
        );
    }

    public function testGenerateValidationHashIsCaseSensitive(): void
    {
        $action = $this->createAction();

        self::assertNotSame(
            $action->generateValidationHash('abc'),
            $action->generateValidationHash('ABC'),
            'Letter case must change the hash.',
        );
    }

    public function testGetVerifyCodeWithFixedCode(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'testme']);

        self::assertSame(
            'testme',
            $action->getVerifyCode(),
            'Fixed code must be returned.',
        );
    }

    public function testGetVerifyCodeWithFixedCodeIgnoresRegenerate(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'testme']);

        self::assertSame(
            'testme',
            $action->getVerifyCode(true),
            'Regeneration must not replace a fixed code.',
        );
    }

    public function testGetVerifyCodeFromSession(): void
    {
        $action = $this->createAction();

        self::assertSame(
            $action->getVerifyCode(),
            $action->getVerifyCode(),
            'Stored code must be reused between calls.',
        );
    }

    public function testGetVerifyCodeRegeneratesWhenRequested(): void
    {
        $action = $this->createAction();
        $codes = [];

        for ($i = 0; $i < 20; $i++) {
            $codes[] = $action->getVerifyCode(true);
        }

        self::assertGreaterThan(
            1,
            count(array_unique($codes)),
            'Regeneration must produce new codes.',
        );
    }

    public function testGenerateVerifyCodeRespectsDefaultLengthBounds(): void
    {
        $action = $this->createAction();

        for ($i = 0; $i < 10; $i++) {
            $length = strlen($this->invokeMethod($action, 'generateVerifyCode'));

            self::assertGreaterThanOrEqual(
                6,
                $length,
                'Code length must not be below the default minimum.',
            );
            self::assertLessThanOrEqual(
                7,
                $length,
                'Code length must not exceed the default maximum.',
            );
        }
    }

    public function testGenerateVerifyCodeRespectsCustomLengthBounds(): void
    {
        $action = $this->createAction(['minLength' => 8, 'maxLength' => 10]);

        for ($i = 0; $i < 10; $i++) {
            $length = strlen($this->invokeMethod($action, 'generateVerifyCode'));

            self::assertGreaterThanOrEqual(
                8,
                $length,
                'Code length must not be below the configured minimum.',
            );
            self::assertLessThanOrEqual(
                10,
                $length,
                'Code length must not exceed the configured maximum.',
            );
        }
    }

    public function testGenerateVerifyCodeClampsMinLengthBelow3(): void
    {
        $action = $this->createAction(['minLength' => 2, 'maxLength' => 5]);
        $length = strlen($this->invokeMethod($action, 'generateVerifyCode'));

        self::assertGreaterThanOrEqual(
            3,
            $length,
            'Minimum length must be raised to 3.',
        );
        self::assertLessThanOrEqual(
            5,
            $length,
            'Code length must not exceed the configured maximum.',
        );
    }

    public function testGenerateVerifyCodeDoesNotClampMinLengthAt3(): void
    {
        $action = $this->createAction(['minLength' => 3, 'maxLength' => 3]);

        self::assertSame(
            3,
            strlen($this->invokeMethod($action, 'generateVerifyCode')),
            'Minimum length of 3 must be kept.',
        );
    }

    public function testGenerateVerifyCodeClampsMaxLengthAbove20(): void
    {
        $action = $this->createAction(['minLength' => 18, 'maxLength' => 21]);
        $length = strlen($this->invokeMethod($action, 'generateVerifyCode'));

        self::assertLessThanOrEqual(
            20,
            $length,
            'Maximum length must be lowered to 20.',
        );
        self::assertGreaterThanOrEqual(
            18,
            $length,
            'Code length must not be below the configured minimum.',
        );
    }

    public function testGenerateVerifyCodeDoesNotClampMaxLengthAt20(): void
    {
        $action = $this->createAction(['minLength' => 20, 'maxLength' => 20]);

        self::assertSame(
            20,
            strlen($this->invokeMethod($action, 'generateVerifyCode')),
            'Maximum length of 20 must be kept.',
        );
    }

    public function testGenerateVerifyCodeAdjustsMaxLengthWhenLessThanMinLength(): void
    {
        $action = $this->createAction(['minLength' => 10, 'maxLength' => 5]);

        self::assertSame(
            10,
            strlen($this->invokeMethod($action, 'generateVerifyCode')),
            'Maximum length must be raised to the minimum length.',
        );
    }

    public function testGenerateVerifyCodeEqualMinAndMaxLength(): void
    {
        $action = $this->createAction(['minLength' => 8, 'maxLength' => 8]);

        self::assertSame(
            8,
            strlen($this->invokeMethod($action, 'generateVerifyCode')),
            'Equal bounds must fix the code length.',
        );
    }

    public function testGenerateVerifyCodeContainsOnlyValidChars(): void
    {
        $action = $this->createAction();

        for ($i = 0; $i < 10; $i++) {
            self::assertMatchesRegularExpression(
                '/^[bcdfghjklmnpqrstvwxyzaeiou]+$/',
                $this->invokeMethod($action, 'generateVerifyCode'),
                'Code must contain only lowercase consonants and vowels.',
            );
        }
    }

    public function testGetSessionKeyFormat(): void
    {
        $action = $this->createAction();

        self::assertSame(
            '__captcha/' . $action->getUniqueId(),
            $this->invokeMethod($action, 'getSessionKey'),
            'Session key must be prefixed with the action unique ID.',
        );
    }

    public function testValidateCorrectCodeCaseSensitive(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'TestCode']);

        self::assertTrue(
            $action->validate('TestCode', true),
            'Exact code must be accepted.',
        );
    }

    public function testValidateWrongCodeCaseSensitive(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'TestCode']);

        self::assertFalse(
            $action->validate('wrongcode', true),
            'Wrong code must be rejected.',
        );
    }

    public function testValidateCaseSensitiveRejectsDifferentCase(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'TestCode']);

        self::assertFalse(
            $action->validate('testcode', true),
            'Different letter case must be rejected.',
        );
    }

    public function testValidateCaseInsensitiveAcceptsDifferentCase(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'TestCode']);

        self::assertTrue(
            $action->validate('testcode', false),
            'Different letter case must be accepted.',
        );
    }

    public function testValidateCaseInsensitiveRejectsWrongCode(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'TestCode']);

        self::assertFalse(
            $action->validate('wrongcode', false),
            'Wrong code must be rejected.',
        );
    }

    public function testValidateRegeneratesCodeAfterTestLimit(): void
    {
        $action = $this->createAction(['testLimit' => 2]);

        $code = $action->getVerifyCode();

        $action->validate('wrong', true);

        self::assertSame(
            $code,
            $action->getVerifyCode(),
            'Code must be kept while attempts remain.',
        );

        $action->validate('wrong', true);

        self::assertNotSame(
            $code,
            $action->getVerifyCode(),
            'Code must be regenerated once the limit is reached.',
        );
    }

    public function testValidateWithUnlimitedTestLimit(): void
    {
        $action = $this->createAction(['testLimit' => 0]);

        $code = $action->getVerifyCode();

        for ($i = 0; $i < 5; $i++) {
            $action->validate('wrong', true);
        }

        self::assertSame(
            $code,
            $action->getVerifyCode(),
            'Code must never be regenerated without a limit.',
        );
    }

    public function testRunWithRefreshReturnsJsonStructure(): void
    {
        $_GET[CaptchaAction::REFRESH_GET_VAR] = 1;

        try {
            $action = $this->createAction(['fixedVerifyCode' => 'testme']);
            Yii::$app->controller = $action->controller;
            $result = $action->run();

            self::assertArrayHasKey(
                'hash1',
                $result,
                'Refresh data must contain the first hash.',
            );
            self::assertArrayHasKey(
                'hash2',
                $result,
                'Refresh data must contain the second hash.',
            );
            self::assertArrayHasKey(
                'url',
                $result,
                'Refresh data must contain the image URL.',
            );
            self::assertSame(
                $action->generateValidationHash('testme'),
                $result['hash1'],
                'First hash must be computed from the code.',
            );
            self::assertSame(
                $action->generateValidationHash('testme'),
                $result['hash2'],
                'Second hash must be computed from the lowercase code.',
            );
        } finally {
            unset($_GET[CaptchaAction::REFRESH_GET_VAR]);
        }
    }

    public function testRunWithRefreshRegeneratesCode(): void
    {
        $action = $this->createAction();
        Yii::$app->controller = $action->controller;
        $codeBefore = $action->getVerifyCode();

        $_GET[CaptchaAction::REFRESH_GET_VAR] = 1;

        try {
            $result = $action->run();
            $codeAfter = $action->getVerifyCode();

            self::assertNotSame(
                $codeBefore,
                $codeAfter,
                'Refresh must regenerate the code.',
            );
            self::assertSame(
                $action->generateValidationHash($codeAfter),
                $result['hash1'],
                'Hash must be computed from the regenerated code.',
            );
        } finally {
            unset($_GET[CaptchaAction::REFRESH_GET_VAR]);
        }
    }

    public function testRunWithRefreshHash2UsesLowercase(): void
    {
        $_GET[CaptchaAction::REFRESH_GET_VAR] = 1;

        try {
            $action = $this->createAction(['fixedVerifyCode' => 'TestMe']);
            Yii::$app->controller = $action->controller;
            $result = $action->run();

            self::assertSame(
                $action->generateValidationHash('TestMe'),
                $result['hash1'],
                'First hash must keep the code case.',
            );
            self::assertSame(
                $action->generateValidationHash('testme'),
                $result['hash2'],
                'Second hash must use the lowercase code.',
            );
            self::assertNotSame(
                $result['hash1'],
                $result['hash2'],
                'Mixed-case code must produce two different hashes.',
            );
        } finally {
            unset($_GET[CaptchaAction::REFRESH_GET_VAR]);
        }
    }

    public function testSetHttpHeadersSetsAllRequiredHeaders(): void
    {
        $action = $this->createAction();

        $this->invokeMethod($action, 'setHttpHeaders');

        $headers = Yii::$app->response->headers;

        self::assertSame(
            'public',
            $headers->get('Pragma'),
            "'Pragma' header mismatch.",
        );
        self::assertSame(
            '0',
            $headers->get('Expires'),
            "'Expires' header mismatch.",
        );
        self::assertSame(
            'must-revalidate, post-check=0, pre-check=0',
            $headers->get('Cache-Control'),
            "'Cache-Control' header mismatch.",
        );
        self::assertSame(
            'binary',
            $headers->get('Content-Transfer-Encoding'),
            "'Content-Transfer-Encoding' header mismatch.",
        );
        self::assertSame(
            'image/png',
            $headers->get('Content-type'),
            "'Content-type' header mismatch.",
        );
    }

    public function testRunWithoutRefreshReturnsImageAndSetsHeaders(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD extension is required.');
        }

        $action = $this->createAction(['fixedVerifyCode' => 'testme']);
        $action->imageLibrary = 'gd';

        self::assertNotEmpty(
            $action->run(),
            'Image data must be returned.',
        );

        $headers = Yii::$app->response->headers;

        self::assertSame(
            'image/png',
            $headers->get('Content-type'),
            "'Content-type' header mismatch.",
        );
        self::assertSame(
            'binary',
            $headers->get('Content-Transfer-Encoding'),
            "'Content-Transfer-Encoding' header mismatch.",
        );
    }

    public function testRenderImageByGDReturnsPngData(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD extension is required.');
        }

        $action = $this->createAction();
        $action->imageLibrary = 'gd';

        self::assertStringStartsWith(
            "\x89PNG",
            $this->invokeMethod($action, 'renderImage', ['testme']),
            'Image data must be a PNG.',
        );
    }

    public function testRenderImageByGDWithTransparentBackground(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD extension is required.');
        }

        $action = $this->createAction(['transparent' => true]);
        $action->imageLibrary = 'gd';

        self::assertStringStartsWith(
            "\x89PNG",
            $this->invokeMethod($action, 'renderImage', ['testme']),
            'Image data must be a PNG.',
        );
    }

    public function testThrowInvalidConfigExceptionForUnsupportedImageLibrary(): void
    {
        $action = $this->createAction(['fixedVerifyCode' => 'test']);
        $action->imageLibrary = 'unsupported';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage("Defined library 'unsupported' is not supported");

        $this->invokeMethod($action, 'renderImage', ['test']);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createAction(array $config = []): CaptchaAction
    {
        return new CaptchaAction('captcha', new Controller('test', Yii::$app), $config);
    }
}
