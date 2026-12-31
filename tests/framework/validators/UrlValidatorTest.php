<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use yii\validators\UrlValidator;
use yii\validators\Validator;
use yii\web\JsExpression;
use yiiunit\data\validators\models\FakedValidationModel;
use yiiunit\framework\validators\stubs\ViewStub;
use yiiunit\TestCase;

/**
 * @group validators
 */
class UrlValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    protected function createValidatorInstance(array $config = []): Validator
    {
        return new UrlValidator($config);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->destroyApplication();
    }

    public function testValidateValue(): void
    {
        $val = new UrlValidator();
        $this->assertFalse($val->validate('google.de'));
        $this->assertTrue($val->validate('http://google.de'));
        $this->assertTrue($val->validate('https://google.de'));
        $this->assertFalse($val->validate('htp://yiiframework.com'));
        $this->assertTrue($val->validate('https://www.google.de/search?q=yii+framework&ie=utf-8&oe=utf-8'
                                        . '&rls=org.mozilla:de:official&client=firefox-a&gws_rd=cr'));
        $this->assertFalse($val->validate('ftp://ftp.ruhr-uni-bochum.de/'));
        $this->assertFalse($val->validate('http://invalid,domain'));
        $this->assertFalse($val->validate('http://example.com,'));
        $this->assertFalse($val->validate('http://example.com*12'));
        $this->assertTrue($val->validate('http://example.com/*12'));
        $this->assertTrue($val->validate('http://example.com/?test'));
        $this->assertTrue($val->validate('http://example.com/#test'));
        $this->assertTrue($val->validate('http://example.com:80/#test'));
        $this->assertTrue($val->validate('http://example.com:65535/#test'));
        $this->assertTrue($val->validate('http://example.com:81/?good'));
        $this->assertTrue($val->validate('http://example.com?test'));
        $this->assertTrue($val->validate('http://example.com#test'));
        $this->assertTrue($val->validate('http://example.com:81#test'));
        $this->assertTrue($val->validate('http://example.com:81?good'));
        $this->assertFalse($val->validate('http://example.com,?test'));
        $this->assertFalse($val->validate('http://example.com:?test'));
        $this->assertFalse($val->validate('http://example.com:test'));
        $this->assertFalse($val->validate('http://example.com:123456/test'));

        $this->assertFalse($val->validate('http://äüö?=!"§$%&/()=}][{³²€.edu'));
    }

    public function testValidateValueWithDefaultScheme(): void
    {
        $val = new UrlValidator(['defaultScheme' => 'https']);
        $this->assertTrue($val->validate('yiiframework.com'));
        $this->assertTrue($val->validate('http://yiiframework.com'));
    }

    public function testValidateValueWithoutScheme(): void
    {
        $val = new UrlValidator(['pattern' => '/(([A-Z0-9][A-Z0-9_-]*)(\.[A-Z0-9][A-Z0-9_-]*)+)/i']);
        $this->assertTrue($val->validate('yiiframework.com'));
    }

    public function testValidateWithCustomScheme(): void
    {
        $val = new UrlValidator([
            'validSchemes' => ['http', 'https', 'ftp', 'ftps'],
            'defaultScheme' => 'http',
        ]);
        $this->assertTrue($val->validate('ftp://ftp.ruhr-uni-bochum.de/'));
        $this->assertTrue($val->validate('google.de'));
        $this->assertTrue($val->validate('http://google.de'));
        $this->assertTrue($val->validate('https://google.de'));
        $this->assertFalse($val->validate('htp://yiiframework.com'));
        // relative urls not supported
        $this->assertFalse($val->validate('//yiiframework.com'));
    }

    public function testValidateWithIdn(): void
    {
        if (!function_exists('idn_to_ascii')) {
            $this->markTestSkipped('intl package required');
        }
        $val = new UrlValidator([
            'enableIDN' => true,
        ]);
        $this->assertTrue($val->validate('http://äüößìà.de'));
        // converted via http://mct.verisign-grs.com/convertServlet
        $this->assertTrue($val->validate('http://xn--zcack7ayc9a.de'));
    }

    public function testValidateLength(): void
    {
        $url = 'http://' . str_pad('base', 2000, 'url') . '.de';
        $val = new UrlValidator();
        $this->assertFalse($val->validate($url));
    }

    public function testValidateAttributeAndError(): void
    {
        $obj = new FakedValidationModel();
        $obj->attr_url = 'http://google.de';
        $val = new UrlValidator();
        $val->validateAttribute($obj, 'attr_url');
        $this->assertFalse($obj->hasErrors('attr_url'));
        $this->assertSame('http://google.de', $obj->attr_url);
        $obj = new FakedValidationModel();
        $val->defaultScheme = 'http';
        $obj->attr_url = 'google.de';
        $val->validateAttribute($obj, 'attr_url');
        $this->assertFalse($obj->hasErrors('attr_url'));
        $this->assertStringContainsStringIgnoringCase('http', $obj->attr_url);
        $obj = new FakedValidationModel();
        $obj->attr_url = 'gttp;/invalid string';
        $val->validateAttribute($obj, 'attr_url');
        $this->assertTrue($obj->hasErrors('attr_url'));
    }

    /**
     * Legacy client-side contract; not applicable to 22.0.
     */
    public function testClientValidateAttribute(): void
    {
        $val = new UrlValidator();
        $obj = new FakedValidationModel();

        $obj->attr_url = 'http://google.de';

        $this->assertSame(
            'yii.validation.url(value, messages, {"pattern":/^(http|https):\\/\\/(([A-Z0-9][A-Z0-9_-]*)(\\.[A-Z0-9][A-Z0-9_-]*)+)(?::\\d{1,5})?(?:$|[?\\/#][^\\n]*$)/i,"message":"attr_url is not a valid URL.","enableIDN":false,"skipOnEmpty":1});',
            $val->clientValidateAttribute($obj, 'attr_url', new ViewStub()),
            'Client script must pin the whole option set.',
        );

        $val->enableIDN = true;

        $this->assertSame(
            'yii.validation.url(value, messages, {"pattern":/^(http|https):\\/\\/(([A-Z0-9][A-Z0-9_-]*)(\\.[A-Z0-9][A-Z0-9_-]*)+)(?::\\d{1,5})?(?:$|[?\\/#][^\\n]*$)/i,"message":"attr_url is not a valid URL.","enableIDN":true,"skipOnEmpty":1});',
            $val->clientValidateAttribute($obj, 'attr_url', new ViewStub()),
            'The IDN flag must reach the client options.',
        );
    }

    /**
     * Legacy client-side contract; not applicable to 22.0.
     */
    public function testGetClientOptions(): void
    {
        $val = new UrlValidator(['defaultScheme' => 'https', 'skipOnEmpty' => true]);
        $obj = new FakedValidationModel();

        $obj->attr_url = 'http://google.de';

        $expected = [
            'pattern' => new JsExpression(
                '/^(http|https):\\/\\/(([A-Z0-9][A-Z0-9_-]*)(\\.[A-Z0-9][A-Z0-9_-]*)+)(?::\\d{1,5})?(?:$|[?\\/#][^\\n]*$)/i'
            ),
            'message' => 'attr_url is not a valid URL.',
            'enableIDN' => false,
            'skipOnEmpty' => 1,
            'defaultScheme' => 'https',
        ];

        $this->assertEquals(
            $expected,
            $val->getClientOptions($obj, 'attr_url'),
            'Client options must pin the expanded schemes and every flag.'
        );

        $val->pattern = '/regex/';

        $options = $val->getClientOptions($obj, 'attr_url');

        $this->assertEquals(
            new JsExpression('/regex/'),
            $options['pattern'],
            'A pattern without the schemes token must be passed through.',
        );
    }

    public function testValidateValueRejectsTrailingNewline(): void
    {
        $validator = new UrlValidator();

        $this->assertFalse($validator->validate("http://example.com\n"));
        $this->assertFalse($validator->validate("http://example.com/path\n"));
        $this->assertFalse($validator->validate("http://example.com/?query\n"));
        $this->assertFalse($validator->validate("http://example.com/#fragment\n"));
        $this->assertFalse($validator->validate("http://example.com/path\nmore"));
        $this->assertTrue($validator->validate('http://example.com/path'));
        $this->assertTrue($validator->validate('http://example.com/?query'));
        $this->assertTrue($validator->validate('http://example.com/#fragment'));
        $this->assertTrue($validator->validate("http://example.com/a\u{2028}b"));
    }

    public function testGetClientOptionsKeepsCustomModifiersAndDropsDollarEndOnly(): void
    {
        $validator = new UrlValidator(['pattern' => '/^{schemes}:\/\/.+$/sD']);
        $model = new FakedValidationModel();

        $options = $validator->getClientOptions($model, 'attr_url');

        $this->assertEquals(new JsExpression('/^(http|https):\/\/.+$/s'), $options['pattern']);
    }
}
