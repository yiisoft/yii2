<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\helpers;

use ArrayObject;
use yii\base\InvalidArgumentException;
use Closure;
use Yii;
use yii\base\DynamicModel;
use yii\db\ArrayExpression;
use yii\helpers\Html;
use yii\helpers\Url;
use yiiunit\framework\helpers\stubs\HtmlTestModel;
use yiiunit\framework\helpers\stubs\MyHtml;
use yiiunit\TestCase;

/**
 * @group helpers
 */
class HtmlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication([
            'components' => [
                'request' => [
                    'class' => 'yii\web\Request',
                    'url' => '/test',
                    'scriptUrl' => '/index.php',
                    'hostInfo' => 'http://www.example.com',
                    'enableCsrfValidation' => false,
                ],
                'response' => [
                    'class' => 'yii\web\Response',
                ],
            ],
        ]);
    }

    public function testEncode(): void
    {
        $this->assertEquals('a&lt;&gt;&amp;&quot;&#039;�', Html::encode("a<>&\"'\x80"));
        $this->assertEquals('Sam &amp; Dark', Html::encode('Sam & Dark'));
    }

    public function testDecode(): void
    {
        $this->assertEquals("a<>&\"'", Html::decode('a&lt;&gt;&amp;&quot;&#039;'));
    }

    public function testTag(): void
    {
        $this->assertEquals('<br>', Html::tag('br'));
        $this->assertEquals('<span></span>', Html::tag('span'));
        $this->assertEquals('<div>content</div>', Html::tag('div', 'content'));
        $this->assertEquals('<input type="text" name="test" value="&lt;&gt;">', Html::tag('input', '', ['type' => 'text', 'name' => 'test', 'value' => '<>']));
        $this->assertEquals('<span disabled></span>', Html::tag('span', '', ['disabled' => true]));
        $this->assertEquals('test', Html::tag(false, 'test'));
        $this->assertEquals('test', Html::tag(null, 'test'));
    }

    public function testBeginTag(): void
    {
        $this->assertEquals('<br>', Html::beginTag('br'));
        $this->assertEquals('<span id="test" class="title">', Html::beginTag('span', ['id' => 'test', 'class' => 'title']));
        $this->assertEquals('', Html::beginTag(null));
        $this->assertEquals('', Html::beginTag(false));
    }

    public function testEndTag(): void
    {
        $this->assertEquals('</br>', Html::endTag('br'));
        $this->assertEquals('</span>', Html::endTag('span'));
        $this->assertEquals('', Html::endTag(null));
        $this->assertEquals('', Html::endTag(false));
    }

    /**
     * Provides tag names rejected by the tag-name allow-list (WHATWG `PCENChar` set plus `:`).
     */
    public static function invalidTagNameProvider(): array
    {
        return [
            'empty' => [''],
            'leading digit' => ['1abc'],
            'only digits' => ['123'],
            'leading hyphen' => ['-abc'],
            'leading colon' => [':abc'],
            'at sign' => ['@click'],
            'leading bang' => ['!--'],
            'leading question mark' => ['?xml'],
            'non-ascii excluded by spec' => ["a\xc3\x97b"],
            'malformed utf-8' => ["caf\xe9"],
            'space' => ['x onclick=alert(1)'],
            'tab' => ["x\tonclick=alert(1)"],
            'newline' => ["x\nonclick=alert(1)"],
            'carriage return' => ["x\ronclick=alert(1)"],
            'form feed' => ["x\fonclick=alert(1)"],
            'vertical tab' => ["x\vonclick=alert(1)"],
            'slash' => ['x/y'],
            'equals sign' => ['x=y'],
            'less than' => ['x<y'],
            'greater than' => ['x>y'],
            'double quote' => ['x"y'],
            'single quote' => ["x'y"],
            'null byte' => ["x\0y"],
            'control char' => ["x\x01y"],
            'delete char' => ["x\x7fy"],
        ];
    }

    /**
     * Provides tag names accepted by the tag-name allow-list, including valid non-ASCII custom-element names.
     */
    public static function validTagNameProvider(): array
    {
        return [
            'lowercase' => ['div'],
            'uppercase' => ['DIV'],
            'single letter' => ['a'],
            'trailing digit' => ['h1'],
            'custom element' => ['my-widget'],
            'svg camel case' => ['feGaussianBlur'],
            'namespaced colon' => ['svg:rect'],
            'underscore' => ['a_b'],
            'dot' => ['a.b'],
            'custom element with underscore and dot' => ['my-el_2.0'],
            'non-ascii latin' => ['my-café'],
            'non-ascii umlaut' => ['app-böx'],
            'greek letter' => ['math-α'],
            'cjk' => ['x-名前'],
            'emoji (U+1F60D)' => ['emotion-😍'],
        ];
    }

    /**
     * @dataProvider invalidTagNameProvider
     */
    public function testThrowInvalidArgumentExceptionForTagNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag name is invalid');

        Html::tag($name, 'content');
    }

    /**
     * @dataProvider invalidTagNameProvider
     */
    public function testThrowInvalidArgumentExceptionForBeginTagNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag name is invalid');

        Html::beginTag($name);
    }

    /**
     * @dataProvider invalidTagNameProvider
     */
    public function testThrowInvalidArgumentExceptionForEndTagNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag name is invalid');

        Html::endTag($name);
    }

    /**
     * @dataProvider validTagNameProvider
     */
    public function testTagAcceptsValidNames(string $name): void
    {
        $this->assertSame("<$name>", Html::beginTag($name), 'Valid tag name must render verbatim.');
    }

    public function testTagAllowsCustomElementNames(): void
    {
        $this->assertEquals(
            '<my-widget>x</my-widget>',
            Html::tag('my-widget', 'x'),
            'Hyphenated names must be allowed.',
        );
    }

    /**
     * Provides the inclusive boundary code points of every WHATWG `PCENChar` Unicode range.
     */
    public static function validTagNameCodePointProvider(): array
    {
        return [
            'U+00B7' => ["x-\u{B7}"],
            'U+00C0' => ["x-\u{C0}"],
            'U+00D6' => ["x-\u{D6}"],
            'U+00D8' => ["x-\u{D8}"],
            'U+00F6' => ["x-\u{F6}"],
            'U+00F8' => ["x-\u{F8}"],
            'U+037D' => ["x-\u{37D}"],
            'U+037F' => ["x-\u{37F}"],
            'U+1FFF' => ["x-\u{1FFF}"],
            'U+200C' => ["x-\u{200C}"],
            'U+200D' => ["x-\u{200D}"],
            'U+203F' => ["x-\u{203F}"],
            'U+2040' => ["x-\u{2040}"],
            'U+2070' => ["x-\u{2070}"],
            'U+218F' => ["x-\u{218F}"],
            'U+2C00' => ["x-\u{2C00}"],
            'U+2FEF' => ["x-\u{2FEF}"],
            'U+3001' => ["x-\u{3001}"],
            'U+D7FF' => ["x-\u{D7FF}"],
            'U+F900' => ["x-\u{F900}"],
            'U+FDCF' => ["x-\u{FDCF}"],
            'U+FDF0' => ["x-\u{FDF0}"],
            'U+FFFD' => ["x-\u{FFFD}"],
            'U+10000' => ["x-\u{10000}"],
            'U+EFFFF' => ["x-\u{EFFFF}"],
        ];
    }

    /**
     * Provides code points just outside the WHATWG `PCENChar` ranges, which must be rejected in a tag name.
     */
    public static function excludedTagNameCodePointProvider(): array
    {
        return [
            'U+00B6 below B7' => ["x-\u{B6}"],
            'U+00D7 gap' => ["x-\u{D7}"],
            'U+00F7 gap' => ["x-\u{F7}"],
            'U+037E gap' => ["x-\u{37E}"],
            'U+2000 gap' => ["x-\u{2000}"],
            'U+2028 gap' => ["x-\u{2028}"],
            'U+2041 gap' => ["x-\u{2041}"],
            'U+2190 gap' => ["x-\u{2190}"],
            'U+2FF0 gap' => ["x-\u{2FF0}"],
            'U+E000 gap' => ["x-\u{E000}"],
            'U+FDD0 noncharacter' => ["x-\u{FDD0}"],
            'U+FFFE noncharacter' => ["x-\u{FFFE}"],
            'U+F0000 above EFFFF' => ["x-\u{F0000}"],
        ];
    }

    /**
     * @dataProvider validTagNameCodePointProvider
     */
    public function testTagAcceptsPcenCharRangeBoundaries(string $name): void
    {
        self::assertSame("<$name>", Html::beginTag($name), 'PCENChar boundary must be accepted in a tag name.');
    }

    /**
     * @dataProvider excludedTagNameCodePointProvider
     */
    public function testThrowInvalidArgumentExceptionForTagNameWithExcludedCodePoint(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag name is invalid');

        Html::tag($name, 'content');
    }

    public function testStyle(): void
    {
        $content = 'a <>';
        $this->assertEquals("<style>{$content}</style>", Html::style($content));
        $this->assertEquals("<style type=\"text/less\">{$content}</style>", Html::style($content, ['type' => 'text/less']));
    }

    public function testStyleCustomAttribute(): void
    {
        $nonce = Yii::$app->security->generateRandomString();
        $this->mockApplication([
            'components' => [
                'view' => [
                    'class' => 'yii\web\View',
                    'styleOptions' => ['nonce' => $nonce],
                ],
            ],
        ]);
        $content = 'a <>';
        $this->assertEquals("<style nonce=\"{$nonce}\">{$content}</style>", Html::style($content));
    }

    public function testScript(): void
    {
        $content = 'a <>';
        $this->assertEquals("<script>{$content}</script>", Html::script($content));
        $this->assertEquals("<script type=\"text/js\">{$content}</script>", Html::script($content, ['type' => 'text/js']));
    }

    public function testScriptCustomAttribute(): void
    {
        $nonce = Yii::$app->security->generateRandomString();
        $this->mockApplication([
            'components' => [
                'view' => [
                    'class' => 'yii\web\View',
                    'scriptOptions' => ['nonce' => $nonce],
                ],
            ],
        ]);
        $content = 'a <>';
        $this->assertEquals("<script nonce=\"{$nonce}\">{$content}</script>", Html::script($content));
    }

    public function testCssFile(): void
    {
        $this->assertEquals('<link href="http://example.com" rel="stylesheet">', Html::cssFile('http://example.com'));
        $this->assertEquals('<link href="/test" rel="stylesheet">', Html::cssFile(''));
        $this->assertEquals("<!--[if IE 9]>\n" . '<link href="http://example.com" rel="stylesheet">' . "\n<![endif]-->", Html::cssFile('http://example.com', ['condition' => 'IE 9']));
        $this->assertEquals("<!--[if (gte IE 9)|(!IE)]><!-->\n" . '<link href="http://example.com" rel="stylesheet">' . "\n<!--<![endif]-->", Html::cssFile('http://example.com', ['condition' => '(gte IE 9)|(!IE)']));
        $this->assertEquals('<noscript><link href="http://example.com" rel="stylesheet"></noscript>', Html::cssFile('http://example.com', ['noscript' => true]));
    }

    public function testJsFile(): void
    {
        $this->assertEquals('<script src="http://example.com"></script>', Html::jsFile('http://example.com'));
        $this->assertEquals('<script src="/test"></script>', Html::jsFile(''));
        $this->assertEquals("<!--[if IE 9]>\n" . '<script src="http://example.com"></script>' . "\n<![endif]-->", Html::jsFile('http://example.com', ['condition' => 'IE 9']));
        $this->assertEquals("<!--[if (gte IE 9)|(!IE)]><!-->\n" . '<script src="http://example.com"></script>' . "\n<!--<![endif]-->", Html::jsFile('http://example.com', ['condition' => '(gte IE 9)|(!IE)']));
    }

    public function testCsrfMetaTagsDisableCsrfValidation(): void
    {
        $this->mockApplication([
            'components' => [
                'request' => [
                    'class' => 'yii\web\Request',
                    'enableCsrfValidation' => false,
                ],
            ],
        ]);
        $this->assertEquals('', Html::csrfMetaTags());
    }

    public function testCsrfMetaTagsEnableCsrfValidation(): void
    {
        $this->mockApplication([
            'components' => [
                'request' => [
                    'class' => 'yii\web\Request',
                    'enableCsrfValidation' => true,
                    'cookieValidationKey' => 'key',
                ],
                'response' => [
                    'class' => 'yii\web\Response',
                ],
            ],
        ]);
        $pattern = '<meta name="csrf-param" content="_csrf">%A<meta name="csrf-token" content="%s">';
        $actual = Html::csrfMetaTags();
        $this->assertStringMatchesFormat($pattern, $actual);
    }

    public function testCsrfMetaTagsEnableCsrfValidationWithoutCookieValidationKey(): void
    {
        $this->mockApplication([
            'components' => [
                'request' => [
                    'class' => 'yii\web\Request',
                    'enableCsrfValidation' => true,
                ],
            ],
        ]);
        $this->expectException('yii\base\InvalidConfigException');
        $this->expectExceptionMessage('yii\web\Request::cookieValidationKey must be configured with a secret key.');
        Html::csrfMetaTags();
    }

    /**
     * @dataProvider dataProviderBeginFormSimulateViaPost
     *
     * @param string $expected
     * @param string $method
     */
    public function testBeginFormSimulateViaPost($expected, $method): void
    {
        $actual = Html::beginForm('/foo', $method);
        $this->assertStringMatchesFormat($expected, $actual);
    }

    /**
     * Data provider for [[testBeginFormSimulateViaPost()]].
     * @return array test data
     */
    public static function dataProviderBeginFormSimulateViaPost(): array
    {
        return [
          ['<form action="/foo" method="GET">', 'GET'],
          ['<form action="/foo" method="POST">', 'POST'],
          ['<form action="/foo" method="post">%A<input type="hidden" name="_method" value="DELETE">', 'DELETE'],
          ['<form action="/foo" method="post">%A<input type="hidden" name="_method" value="GETFOO">', 'GETFOO'],
          ['<form action="/foo" method="post">%A<input type="hidden" name="_method" value="POSTFOO">', 'POSTFOO'],
          ['<form action="/foo" method="post">%A<input type="hidden" name="_method" value="POSTFOOPOST">', 'POSTFOOPOST'],
        ];
    }

    public function testBeginForm(): void
    {
        $this->assertEquals('<form action="/test" method="post">', Html::beginForm());
        $this->assertEquals('<form action="/example" method="get">', Html::beginForm('/example', 'get'));
        $hiddens = [
            '<input type="hidden" name="id" value="1">',
            '<input type="hidden" name="title" value="&lt;">',
        ];
        $this->assertEquals('<form action="/example" method="get">' . "\n" . implode("\n", $hiddens), Html::beginForm('/example?id=1&title=%3C', 'get'));

        $expected = '<form action="/foo" method="GET">%A<input type="hidden" name="p" value="">';
        $actual = Html::beginForm('/foo?p', 'GET');
        $this->assertStringMatchesFormat($expected, $actual);
    }

    public function testEndForm(): void
    {
        $this->assertEquals('</form>', Html::endForm());
    }

    public function testA(): void
    {
        $this->assertEquals('<a>something<></a>', Html::a('something<>'));
        $this->assertEquals('<a href="/example">something</a>', Html::a('something', '/example'));
        $this->assertEquals('<a href="/test">something</a>', Html::a('something', ''));
        $this->assertEquals('<a href="http://www.быстроном.рф">http://www.быстроном.рф</a>', Html::a('http://www.быстроном.рф', 'http://www.быстроном.рф'));
        $this->assertEquals('<a href="https://www.example.com/index.php?r=site%2Ftest">Test page</a>', Html::a('Test page', Url::to(['/site/test'], 'https')));
    }

    public function testMailto(): void
    {
        $this->assertEquals('<a href="mailto:test&lt;&gt;">test<></a>', Html::mailto('test<>'));
        $this->assertEquals('<a href="mailto:test&gt;">test<></a>', Html::mailto('test<>', 'test>'));
    }

    /**
     * @return array
     */
    public static function imgDataProvider(): array
    {
        return [
            [
                '<img src="/example" alt="">',
                '/example',
                [],
            ],
            [
                '<img src="/test" alt="">',
                '',
                [],
            ],
            [
                '<img src="/example" width="10" alt="something">',
                '/example',
                [
                    'alt' => 'something',
                    'width' => 10,
                ],
            ],
            [
                '<img src="/base-url" srcset="" alt="">',
                '/base-url',
                [
                    'srcset' => [
                    ],
                ],
            ],
            [
                '<img src="/base-url" srcset="/example-9001w 9001w" alt="">',
                '/base-url',
                [
                    'srcset' => [
                        '9001w' => '/example-9001w',
                    ],
                ],
            ],
            [
                '<img src="/base-url" srcset="/example-100w 100w,/example-500w 500w,/example-1500w 1500w" alt="">',
                '/base-url',
                [
                    'srcset' => [
                        '100w' => '/example-100w',
                        '500w' => '/example-500w',
                        '1500w' => '/example-1500w',
                    ],
                ],
            ],
            [
                '<img src="/base-url" srcset="/example-1x 1x,/example-2x 2x,/example-3x 3x,/example-4x 4x,/example-5x 5x" alt="">',
                '/base-url',
                [
                    'srcset' => [
                        '1x' => '/example-1x',
                        '2x' => '/example-2x',
                        '3x' => '/example-3x',
                        '4x' => '/example-4x',
                        '5x' => '/example-5x',
                    ],
                ],
            ],
            [
                '<img src="/base-url" srcset="/example-1.42x 1.42x,/example-2.0x 2.0x,/example-3.99999x 3.99999x" alt="">',
                '/base-url',
                [
                    'srcset' => [
                        '1.42x' => '/example-1.42x',
                        '2.0x' => '/example-2.0x',
                        '3.99999x' => '/example-3.99999x',
                    ],
                ],
            ],
            [
                '<img src="/base-url" srcset="/example-1x 1x,/example-2x 2x,/example-3x 3x" alt="">',
                '/base-url',
                [
                    'srcset' => '/example-1x 1x,/example-2x 2x,/example-3x 3x',
                ],
            ],
        ];
    }

    /**
     * @dataProvider imgDataProvider
     * @param string $expected
     * @param string $src
     * @param array $options
     */
    public function testImg($expected, $src, $options): void
    {
        $this->assertEquals($expected, Html::img($src, $options));
    }

    public function testLabel(): void
    {
        $this->assertEquals('<label>something<></label>', Html::label('something<>'));
        $this->assertEquals('<label for="a">something<></label>', Html::label('something<>', 'a'));
        $this->assertEquals('<label class="test" for="a">something<></label>', Html::label('something<>', 'a', ['class' => 'test']));
    }

    public function testButton(): void
    {
        $this->assertEquals('<button type="button">Button</button>', Html::button());
        $this->assertEquals('<button type="button" name="test" value="value">content<></button>', Html::button('content<>', ['name' => 'test', 'value' => 'value']));
        $this->assertEquals('<button type="submit" class="t" name="test" value="value">content<></button>', Html::button('content<>', ['type' => 'submit', 'name' => 'test', 'value' => 'value', 'class' => 't']));
    }

    public function testSubmitButton(): void
    {
        $this->assertEquals('<button type="submit">Submit</button>', Html::submitButton());
        $this->assertEquals('<button type="submit" class="t" name="test" value="value">content<></button>', Html::submitButton('content<>', ['name' => 'test', 'value' => 'value', 'class' => 't']));
    }

    public function testResetButton(): void
    {
        $this->assertEquals('<button type="reset">Reset</button>', Html::resetButton());
        $this->assertEquals('<button type="reset" class="t" name="test" value="value">content<></button>', Html::resetButton('content<>', ['name' => 'test', 'value' => 'value', 'class' => 't']));
    }

    public function testInput(): void
    {
        $this->assertEquals('<input type="text">', Html::input('text'));
        $this->assertEquals('<input type="text" class="t" name="test" value="value">', Html::input('text', 'test', 'value', ['class' => 't']));
    }

    public function testButtonInput(): void
    {
        $this->assertEquals('<input type="button" value="Button">', Html::buttonInput());
        $this->assertEquals('<input type="button" class="a" name="test" value="text">', Html::buttonInput('text', ['name' => 'test', 'class' => 'a']));
    }

    public function testSubmitInput(): void
    {
        $this->assertEquals('<input type="submit" value="Submit">', Html::submitInput());
        $this->assertEquals('<input type="submit" class="a" name="test" value="text">', Html::submitInput('text', ['name' => 'test', 'class' => 'a']));
    }

    public function testResetInput(): void
    {
        $this->assertEquals('<input type="reset" value="Reset">', Html::resetInput());
        $this->assertEquals('<input type="reset" class="a" name="test" value="text">', Html::resetInput('text', ['name' => 'test', 'class' => 'a']));
    }

    public function testTextInput(): void
    {
        $this->assertEquals('<input type="text" name="test">', Html::textInput('test'));
        $this->assertEquals('<input type="text" class="t" name="test" value="value">', Html::textInput('test', 'value', ['class' => 't']));
    }

    public function testHiddenInput(): void
    {
        $this->assertEquals('<input type="hidden" name="test">', Html::hiddenInput('test'));
        $this->assertEquals('<input type="hidden" class="t" name="test" value="value">', Html::hiddenInput('test', 'value', ['class' => 't']));
    }

    public function testPasswordInput(): void
    {
        $this->assertEquals('<input type="password" name="test">', Html::passwordInput('test'));
        $this->assertEquals('<input type="password" class="t" name="test" value="value">', Html::passwordInput('test', 'value', ['class' => 't']));
    }

    public function testFileInput(): void
    {
        $this->assertEquals('<input type="file" name="test">', Html::fileInput('test'));
        $this->assertEquals('<input type="file" class="t" name="test" value="value">', Html::fileInput('test', 'value', ['class' => 't']));
    }

    /**
     * @return array
     */
    public static function textareaDataProvider(): array
    {
        return [
            [
                '<textarea name="test"></textarea>',
                'test',
                null,
                [],
            ],
            [
                '<textarea class="t" name="test">value&lt;&gt;</textarea>',
                'test',
                'value<>',
                ['class' => 't'],
            ],
            [
                '<textarea name="test">value&amp;lt;&amp;gt;</textarea>',
                'test',
                'value&lt;&gt;',
                [],
            ],
            [
                '<textarea name="test">value&lt;&gt;</textarea>',
                'test',
                'value&lt;&gt;',
                ['doubleEncode' => false],
            ],
        ];
    }

    /**
     * @dataProvider textareaDataProvider
     * @param string $expected
     * @param string $name
     * @param string $value
     * @param array $options
     */
    public function testTextarea($expected, $name, $value, $options): void
    {
        $this->assertEquals($expected, Html::textarea($name, $value, $options));
    }

    public function testRadio(): void
    {
        $this->assertEquals('<input type="radio" name="test" value="1">', Html::radio('test'));
        $this->assertEquals('<input type="radio" class="a" name="test" checked>', Html::radio('test', true, ['class' => 'a', 'value' => null]));
        $this->assertEquals('<input type="hidden" name="test" value="0"><input type="radio" class="a" name="test" value="2" checked>', Html::radio('test', true, [
            'class' => 'a',
            'uncheck' => '0',
            'value' => 2
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0" disabled><input type="radio" name="test" value="2" disabled>', Html::radio('test', false, [
            'disabled' => true,
            'uncheck' => '0',
            'value' => 2
        ]));

        $this->assertEquals('<label class="bbb"><input type="radio" class="a" name="test" checked> ccc</label>', Html::radio('test', true, [
            'class' => 'a',
            'value' => null,
            'label' => 'ccc',
            'labelOptions' => ['class' => 'bbb'],
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0"><label><input type="radio" class="a" name="test" value="2" checked> ccc</label>', Html::radio('test', true, [
            'class' => 'a',
            'uncheck' => '0',
            'label' => 'ccc',
            'value' => 2,
        ]));
    }

    public function testCheckbox(): void
    {
        $this->assertEquals('<input type="checkbox" name="test" value="1">', Html::checkbox('test'));
        $this->assertEquals('<input type="checkbox" class="a" name="test" checked>', Html::checkbox('test', true, ['class' => 'a', 'value' => null]));
        $this->assertEquals('<input type="hidden" name="test" value="0"><input type="checkbox" class="a" name="test" value="2" checked>', Html::checkbox('test', true, [
            'class' => 'a',
            'uncheck' => '0',
            'value' => 2
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0" disabled><input type="checkbox" name="test" value="2" disabled>', Html::checkbox('test', false, [
            'disabled' => true,
            'uncheck' => '0',
            'value' => 2
        ]));

        $this->assertEquals('<label class="bbb"><input type="checkbox" class="a" name="test" checked> ccc</label>', Html::checkbox('test', true, [
            'class' => 'a',
            'value' => null,
            'label' => 'ccc',
            'labelOptions' => ['class' => 'bbb'],
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0"><label><input type="checkbox" class="a" name="test" value="2" checked> ccc</label>', Html::checkbox('test', true, [
            'class' => 'a',
            'uncheck' => '0',
            'label' => 'ccc',
            'value' => 2,
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0" form="test-form"><label><input type="checkbox" class="a" name="test" value="2" form="test-form" checked> ccc</label>', Html::checkbox('test', true, [
            'class' => 'a',
            'uncheck' => '0',
            'label' => 'ccc',
            'value' => 2,
            'form' => 'test-form',
        ]));
        $this->assertEquals('<input type="hidden" name="test" value="0"><label><input type="checkbox" class="a" name="test" value="2" checked> ccc</label>', Html::checkbox('test', false, [
            'class' => 'a',
            'uncheck' => '0',
            'label' => 'ccc',
            'value' => 2,
            'checked' => true,
        ]));
    }

    public function testDropDownList(): void
    {
        $expected = <<<'EOD'
<select name="test">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::dropDownList('test'));

        $expected = <<<'EOD'
<select name="test">
<option value="value1">text1</option>
<option value="value2">text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::dropDownList('test', null, $this->getDataItems()));

        $expected = <<<'EOD'
<select name="test">
<option value="value1">text1</option>
<option value="value2" selected>text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::dropDownList('test', 'value2', $this->getDataItems()));
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', null, $this->getDataItems(), [
                'options' => [
                    'value2' => ['selected' => true],
                ],
            ])
        );

        $expected = <<<'EOD'
<select name="test[]" multiple="true" size="4">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::dropDownList('test', null, [], ['multiple' => 'true']));

        $expected = <<<'EOD'
<select name="test[]" multiple="true" size="4">
<option value="0" selected>zero</option>
<option value="1">one</option>
<option value="value3">text3</option>
</select>
EOD;
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', [0], $this->getDataItems3(), ['multiple' => 'true'])
        );
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', new ArrayObject([0]), $this->getDataItems3(), ['multiple' => 'true'])
        );

        $expected = <<<'EOD'
<select name="test[]" multiple="true" size="4">
<option value="0">zero</option>
<option value="1" selected>one</option>
<option value="value3" selected>text3</option>
</select>
EOD;
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', ['1', 'value3'], $this->getDataItems3(), ['multiple' => 'true'])
        );
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList(
                'test',
                new ArrayObject(['1', 'value3']),
                $this->getDataItems3(),
                ['multiple' => 'true']
            )
        );
    }

    public static function providerForNonStrictBooleanDropDownList(): array
    {
        return [
            [null, false, false, false],
            ['', true, false, false],
            [0, false, false, true],
            [1, false, true, false],
            ['0', false, false, true],
            ['1', false, true, false],
            [false, false, false, true],
            [true, false, true, false],
        ];
    }

    /**
     * @dataProvider providerForNonStrictBooleanDropDownList
     */
    public function testNonStrictBooleanDropDownList($selection, $selectedEmpty, $selectedYes, $selectedNo): void
    {
        $selectedEmpty = $selectedEmpty ? ' selected' : '';
        $selectedYes = $selectedYes ? ' selected' : '';
        $selectedNo = $selectedNo ? ' selected' : '';
        $expected = <<<HTML
<select name="test">
<option value=""$selectedEmpty></option>
<option value="1"$selectedYes>Yes</option>
<option value="0"$selectedNo>No</option>
</select>
HTML;
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', $selection, ['' => '', '1' => 'Yes', '0' => 'No'])
        );
    }

    public static function providerForStrictBooleanDropDownList(): array
    {
        return [
            [null, false, false, false],
            ['', true, false, false],
            [0, false, false, true],
            [1, false, true, false],
            ['0', false, false, true],
            ['1', false, true, false],
            [false, false, false, true],
            [true, false, true, false],
        ];
    }

    /**
     * @dataProvider providerForStrictBooleanDropDownList
     */
    public function testStrictBooleanDropDownList($selection, $selectedEmpty, $selectedYes, $selectedNo): void
    {
        $selectedEmpty = $selectedEmpty ? ' selected' : '';
        $selectedYes = $selectedYes ? ' selected' : '';
        $selectedNo = $selectedNo ? ' selected' : '';
        $expected = <<<HTML
<select name="test">
<option value=""$selectedEmpty></option>
<option value="1"$selectedYes>Yes</option>
<option value="0"$selectedNo>No</option>
</select>
HTML;
        $this->assertEqualsWithoutLE(
            $expected,
            Html::dropDownList('test', $selection, ['' => '', '1' => 'Yes', '0' => 'No'], ['strict' => true])
        );
    }

    public function testListBox(): void
    {
        $expected = <<<'EOD'
<select name="test" size="4">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test'));
        $expected = <<<'EOD'
<select name="test" size="5">
<option value="value1">text1</option>
<option value="value2">text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, $this->getDataItems(), ['size' => 5]));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1&lt;&gt;">text1&lt;&gt;</option>
<option value="value  2">text  2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, $this->getDataItems2()));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1&lt;&gt;">text1&lt;&gt;</option>
<option value="value  2">text&nbsp;&nbsp;2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, $this->getDataItems2(), ['encodeSpaces' => true]));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1&lt;&gt;">text1<></option>
<option value="value  2">text  2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, $this->getDataItems2(), ['encode' => false]));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1&lt;&gt;">text1<></option>
<option value="value  2">text&nbsp;&nbsp;2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, $this->getDataItems2(), ['encodeSpaces' => true, 'encode' => false]));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1">text1</option>
<option value="value2" selected>text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', 'value2', $this->getDataItems()));
        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1" selected>text1</option>
<option value="value2" selected>text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', ['value1', 'value2'], $this->getDataItems()));

        $expected = <<<'EOD'
<select name="test[]" multiple size="4">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', null, [], ['multiple' => true]));
        $this->assertEqualsWithoutLE($expected, Html::listBox('test[]', null, [], ['multiple' => true]));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0"><select name="test" size="4">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', '', [], ['unselect' => '0']));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0" disabled><select name="test" disabled size="4">

</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', '', [], ['unselect' => '0', 'disabled' => true]));

        $expected = <<<'EOD'
<select name="test" size="4">
<option value="value1" selected>text1</option>
<option value="value2" selected>text2</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', new ArrayObject(['value1', 'value2']), $this->getDataItems()));

        $expected = <<<'EOD'
<select name="test" size="4">
<option value="0" selected>zero</option>
<option value="1">one</option>
<option value="value3">text3</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', [0], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', new ArrayObject([0]), $this->getDataItems3()));

        $expected = <<<'EOD'
<select name="test" size="4">
<option value="0">zero</option>
<option value="1" selected>one</option>
<option value="value3" selected>text3</option>
</select>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', ['1', 'value3'], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::listBox('test', new ArrayObject(['1', 'value3']), $this->getDataItems3()));
    }

    public function testCheckboxList(): void
    {
        $this->assertEquals('<div></div>', Html::checkboxList('test'));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="value1"> text1</label>
<label><input type="checkbox" name="test[]" value="value2" checked> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['value2'], $this->getDataItems()));
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test[]', ['value2'], $this->getDataItems()));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="value1&lt;&gt;"> text1&lt;&gt;</label>
<label><input type="checkbox" name="test[]" value="value  2"> text  2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['value2'], $this->getDataItems2()));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0"><div><label><input type="checkbox" name="test[]" value="value1"> text1</label><br>
<label><input type="checkbox" name="test[]" value="value2" checked> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['value2'], $this->getDataItems(), [
            'separator' => "<br>\n",
            'unselect' => '0',
        ]));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0" disabled><div><label><input type="checkbox" name="test[]" value="value1"> text1</label><br>
<label><input type="checkbox" name="test[]" value="value2"> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', null, $this->getDataItems(), [
            'separator' => "<br>\n",
            'unselect' => '0',
            'disabled' => true,
        ]));

        $expected = <<<'EOD'
<div>0<label>text1 <input type="checkbox" name="test[]" value="value1"></label>
1<label>text2 <input type="checkbox" name="test[]" value="value2" checked></label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['value2'], $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::checkbox($name, $checked, ['value' => $value]));
            },
        ]));

        $expected = <<<'EOD'
0<label>text1 <input type="checkbox" name="test[]" value="value1"></label>
1<label>text2 <input type="checkbox" name="test[]" value="value2" checked></label>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['value2'], $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::checkbox($name, $checked, ['value' => $value]));
            },
            'tag' => false,
        ]));


        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', new ArrayObject(['value2']), $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::checkbox($name, $checked, ['value' => $value]));
            },
            'tag' => false,
        ]));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="0" checked> zero</label>
<label><input type="checkbox" name="test[]" value="1"> one</label>
<label><input type="checkbox" name="test[]" value="value3"> text3</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', [0], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', new ArrayObject([0]), $this->getDataItems3()));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="0"> zero</label>
<label><input type="checkbox" name="test[]" value="1" checked> one</label>
<label><input type="checkbox" name="test[]" value="value3" checked> text3</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['1', 'value3'], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', new ArrayObject(['1', 'value3']), $this->getDataItems3()));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="0"> Test Label</label>
<label><input type="checkbox" name="test[]" value="0"> Test Label</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', null, $this->getDataItems(), [
            'itemOptions' => [
                'value' => 0,
                'label' => 'Test Label'
            ]
        ]));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="1"> 1</label>
<label><input type="checkbox" name="test[]" value="1.1" checked> 1.1</label>
<label><input type="checkbox" name="test[]" value="1.10"> 1.10</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', ['1.1'], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10'], ['strict' => true]));
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', [1.1], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10'], ['strict' => true]));

        $expected = <<<'EOD'
<div><label><input type="checkbox" name="test[]" value="1"> 1</label>
<label><input type="checkbox" name="test[]" value="1.1" checked> 1.1</label>
<label><input type="checkbox" name="test[]" value="1.10" checked> 1.10</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::checkboxList('test', [1.1], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10']));
    }

    public function testRadioListWithArrayExpression(): void
    {
        $selection = new ArrayExpression(['first']);

        $output = Html::radioList(
            'test',
            $selection,
            [
                'first' => 'first',
                'second' => 'second'
            ]
        );

        $this->assertEqualsWithoutLE('<div><label><input type="radio" name="test" value="first" checked> first</label>
<label><input type="radio" name="test" value="second"> second</label></div>', $output);
    }

    public function testCheckboxListWithArrayExpression(): void
    {
        $selection = new ArrayExpression(['first']);

        $output = Html::checkboxList(
            'test',
            $selection,
            [
                'first' => 'first',
                'second' => 'second'
            ]
        );

        $this->assertEqualsWithoutLE('<div><label><input type="checkbox" name="test[]" value="first" checked> first</label>
<label><input type="checkbox" name="test[]" value="second"> second</label></div>', $output);
    }

    public function testRenderSelectOptionsWithArrayExpression(): void
    {
        $selection = new ArrayExpression(['first']);

        $output = Html::renderSelectOptions(
            $selection,
            [
                'first' => 'first',
                'second' => 'second'
            ]
        );

        $this->assertEqualsWithoutLE('<option value="first" selected>first</option>
<option value="second">second</option>', $output);
    }

    public function testRadioList(): void
    {
        $this->assertEquals('<div></div>', Html::radioList('test'));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="value1"> text1</label>
<label><input type="radio" name="test" value="value2" checked> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value2'], $this->getDataItems()));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="value1&lt;&gt;"> text1&lt;&gt;</label>
<label><input type="radio" name="test" value="value  2"> text  2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value2'], $this->getDataItems2()));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0"><div><label><input type="radio" name="test" value="value1"> text1</label><br>
<label><input type="radio" name="test" value="value2" checked> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value2'], $this->getDataItems(), [
            'separator' => "<br>\n",
            'unselect' => '0',
        ]));

        $expected = <<<'EOD'
<input type="hidden" name="test" value="0" disabled><div><label><input type="radio" name="test" value="value1"> text1</label><br>
<label><input type="radio" name="test" value="value2"> text2</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', null, $this->getDataItems(), [
            'separator' => "<br>\n",
            'unselect' => '0',
            'disabled' => true,
        ]));

        $expected = <<<'EOD'
<div>0<label>text1 <input type="radio" name="test" value="value1"></label>
1<label>text2 <input type="radio" name="test" value="value2" checked></label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value2'], $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::radio($name, $checked, ['value' => $value]));
            },
        ]));

        $expected = <<<'EOD'
0<label>text1 <input type="radio" name="test" value="value1"></label>
1<label>text2 <input type="radio" name="test" value="value2" checked></label>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value2'], $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::radio($name, $checked, ['value' => $value]));
            },
            'tag' => false,
        ]));

        $this->assertEqualsWithoutLE($expected, Html::radioList('test', new ArrayObject(['value2']), $this->getDataItems(), [
            'item' => function ($index, $label, $name, $checked, $value) {
                return $index . Html::label($label . ' ' . Html::radio($name, $checked, ['value' => $value]));
            },
            'tag' => false,
        ]));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="0" checked> zero</label>
<label><input type="radio" name="test" value="1"> one</label>
<label><input type="radio" name="test" value="value3"> text3</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', [0], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', new ArrayObject([0]), $this->getDataItems3()));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="0"> zero</label>
<label><input type="radio" name="test" value="1"> one</label>
<label><input type="radio" name="test" value="value3" checked> text3</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['value3'], $this->getDataItems3()));
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', new ArrayObject(['value3']), $this->getDataItems3()));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="0"> Test Label</label>
<label><input type="radio" name="test" value="0"> Test Label</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', null, $this->getDataItems(), [
            'itemOptions' => [
                'value' => 0,
                'label' => 'Test Label'
            ]
        ]));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="1"> 1</label>
<label><input type="radio" name="test" value="1.1" checked> 1.1</label>
<label><input type="radio" name="test" value="1.10"> 1.10</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['1.1'], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10'], ['strict' => true]));
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', [1.1], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10'], ['strict' => true]));

        $expected = <<<'EOD'
<div><label><input type="radio" name="test" value="1"> 1</label>
<label><input type="radio" name="test" value="1.1" checked> 1.1</label>
<label><input type="radio" name="test" value="1.10" checked> 1.10</label></div>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::radioList('test', ['1.1'], ['1' => '1', '1.1' => '1.1', '1.10' => '1.10']));
    }

    public function testUl(): void
    {
        $data = [
            1, 'abc', '<>',
        ];
        $expected = <<<'EOD'
<ul>
<li>1</li>
<li>abc</li>
<li>&lt;&gt;</li>
</ul>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::ul($data));
        $expected = <<<'EOD'
<ul class="test">
<li class="item-0">1</li>
<li class="item-1">abc</li>
<li class="item-2"><></li>
</ul>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::ul($data, [
            'class' => 'test',
            'item' => function ($item, $index) {
                return "<li class=\"item-$index\">$item</li>";
            },
        ]));

        $this->assertEquals('<ul class="test"></ul>', Html::ul([], ['class' => 'test']));

        $this->assertStringMatchesFormat('<foo>%A</foo>', Html::ul([], ['tag' => 'foo']));
    }

    public function testOl(): void
    {
        $data = [
            1, 'abc', '<>',
        ];
        $expected = <<<'EOD'
<ol>
<li class="ti">1</li>
<li class="ti">abc</li>
<li class="ti">&lt;&gt;</li>
</ol>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::ol($data, [
            'itemOptions' => ['class' => 'ti'],
        ]));
        $expected = <<<'EOD'
<ol class="test">
<li class="item-0">1</li>
<li class="item-1">abc</li>
<li class="item-2"><></li>
</ol>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::ol($data, [
            'class' => 'test',
            'item' => function ($item, $index) {
                return "<li class=\"item-$index\">$item</li>";
            },
        ]));

        $this->assertEquals('<ol class="test"></ol>', Html::ol([], ['class' => 'test']));
    }

    public function testRenderOptions(): void
    {
        $data = [
            'value1' => 'label1',
            'group1' => [
                'value11' => 'label11',
                'group11' => [
                    'value111' => 'label111',
                ],
                'group12' => [],
            ],
            'value2' => 'label2',
            'group2' => [],
        ];
        $expected = <<<'EOD'
<option value="">please&nbsp;select&lt;&gt;</option>
<option value="value1" selected>label1</option>
<optgroup label="group1">
<option value="value11">label11</option>
<optgroup label="group11">
<option class="option" value="value111" selected>label111</option>
</optgroup>
<optgroup class="group" label="group12">

</optgroup>
</optgroup>
<option value="value2">label2</option>
<optgroup label="group2">

</optgroup>
EOD;
        $attributes = [
            'prompt' => 'please select<>',
            'options' => [
                'value111' => ['class' => 'option'],
            ],
            'groups' => [
                'group12' => ['class' => 'group'],
            ],
            'encodeSpaces' => true,
        ];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(['value111', 'value1'], $data, $attributes));

        $attributes = [
            'prompt' => 'please select<>',
            'options' => [
                'value111' => ['class' => 'option'],
            ],
            'groups' => [
                'group12' => ['class' => 'group'],
            ],
        ];
        $this->assertEqualsWithoutLE(str_replace('&nbsp;', ' ', $expected), Html::renderSelectOptions(['value111', 'value1'], $data, $attributes));

        // Attributes for prompt (https://github.com/yiisoft/yii2/issues/7420)

        $data = [
            'value1' => 'label1',
            'value2' => 'label2',
        ];
        $expected = <<<'EOD'
<option class="prompt" value="-1" label="None">Please select</option>
<option value="value1" selected>label1</option>
<option value="value2">label2</option>
EOD;
        $attributes = [
            'prompt' => [
                'text' => 'Please select', 'options' => ['class' => 'prompt', 'value' => '-1', 'label' => 'None'],
            ],
        ];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(['value1'], $data, $attributes));

        $expected = <<<'EOD'
<option value="1">1</option>
<option value="1.1" selected>1.1</option>
<option value="1.10">1.10</option>
EOD;
        $data = ['1' => '1', '1.1' => '1.1', '1.10' => '1.10'];
        $attributes = ['strict' => true];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(['1.1'], $data, $attributes));
        $attributes = ['strict' => true];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions([1.1], $data, $attributes));

        $expected = <<<'EOD'
<option value="1">1</option>
<option value="1.1" selected>1.1</option>
<option value="1.10" selected>1.10</option>
EOD;
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions([1.1], $data));

        $expected = <<<'EOD'
<option value="1">1</option>
<option value="1.1">1.1</option>
<optgroup label="group">
<option value="1.10" selected>1.10</option>
</optgroup>
EOD;
        $data = ['1' => '1', '1.1' => '1.1', 'group' => ['1.10' => '1.10']];
        $attributes = ['strict' => true];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(['1.10'], $data, $attributes));

        $expected = <<<'EOD'
<option value="">Please select</option>
<option value="1">Yes</option>
<option value="0" selected>No</option>
EOD;
        $data = [true => 'Yes', false => 'No'];
        $attributes = ['prompt' => 'Please select'];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(false, $data, $attributes));
        //$attributes = ['prompt' => 'Please select'];
        //$this->assertEqualsWithoutLE($expected, Html::renderSelectOptions([false], $data, $attributes));

        $attributes = ['prompt' => 'Please select', 'strict' => true];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions(false, $data, $attributes));
        $attributes = ['prompt' => 'Please select', 'strict' => true];
        $this->assertEqualsWithoutLE($expected, Html::renderSelectOptions([false], $data, $attributes));
    }

    public function testRenderTagAttributes(): void
    {
        $this->assertEquals('', Html::renderTagAttributes([]));
        $this->assertEquals(' name="test" value="1&lt;&gt;"', Html::renderTagAttributes(['name' => 'test', 'empty' => null, 'value' => '1<>']));
        $this->assertEquals(' checked disabled', Html::renderTagAttributes(['checked' => true, 'disabled' => true, 'hidden' => false]));
        $this->assertEquals(' class="first second"', Html::renderTagAttributes(['class' => ['first', 'second']]));
        $this->assertEquals(' class="first second"', Html::renderTagAttributes(['class' => ['first', null, 'second', '']]));
        Html::$normalizeClassAttribute = true;
        $this->assertEquals(' class="first second"', Html::renderTagAttributes(['class' => ['first second', 'first']]));
        $this->assertEquals('', Html::renderTagAttributes(['class' => []]));
        $this->assertEquals(' style="width: 100px; height: 200px;"', Html::renderTagAttributes(['style' => ['width' => '100px', 'height' => '200px']]));
        $this->assertEquals('', Html::renderTagAttributes(['style' => []]));

        $attributes = [
            'data' => [
                'foo' => [],
            ],
        ];
        $this->assertEquals(' data-foo=\'[]\'', Html::renderTagAttributes($attributes));

        $attributes = [
            'data' => [
                'foo' => true,
            ],
        ];
        $this->assertEquals(' data-foo', Html::renderTagAttributes($attributes));

        $attributes = [
            'data' => [
                'foo' => false,
            ],
        ];
        $this->assertEquals('', Html::renderTagAttributes($attributes));


        $attributes = [
            'data' => [
                'foo' => null,
            ],
        ];
        $this->assertEquals('', Html::renderTagAttributes($attributes));
    }

    /**
     * Provides attribute names rejected by the deny-list (control characters, whitespace, quotes, `<>/=`).
     */
    public static function invalidAttributeNameProvider(): array
    {
        return [
            'empty' => [''],
            'space' => ['x onclick=alert(1)'],
            'tab' => ["x\tonclick=alert(1)"],
            'newline' => ["x\nonclick=alert(1)"],
            'carriage return' => ["x\ronclick=alert(1)"],
            'form feed' => ["x\fonclick=alert(1)"],
            'vertical tab' => ["x\vonclick=alert(1)"],
            'slash' => ['x/y'],
            'equals sign' => ['x=y'],
            'less than' => ['x<y'],
            'greater than' => ['x>y'],
            'double quote' => ['x"y'],
            'single quote' => ["x'y"],
            'null byte' => ["x\0y"],
            'control char SOH' => ["x\x01y"],
            'control char US' => ["x\x1fy"],
            'delete char' => ["x\x7fy"],
        ];
    }

    /**
     * @dataProvider invalidAttributeNameProvider
     */
    public function testThrowInvalidArgumentExceptionForAttributeNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name is invalid');

        Html::renderTagAttributes([$name => 'value']);
    }

    /**
     * @dataProvider invalidAttributeNameProvider
     */
    public function testThrowInvalidArgumentExceptionForBooleanAttributeNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name is invalid');

        Html::renderTagAttributes([$name => true]);
    }

    /**
     * @dataProvider invalidAttributeNameProvider
     */
    public function testThrowInvalidArgumentExceptionForDataSubKeyNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name is invalid');

        Html::renderTagAttributes(['data' => [$name => 'value']]);
    }

    /**
     * @dataProvider invalidAttributeNameProvider
     */
    public function testThrowInvalidArgumentExceptionForBooleanDataSubKeyNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name is invalid');

        Html::renderTagAttributes(['data' => [$name => true]]);
    }

    /**
     * @dataProvider invalidAttributeNameProvider
     */
    public function testThrowInvalidArgumentExceptionForJsonDataSubKeyNameWithInvalidCharacters(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name is invalid');

        Html::renderTagAttributes(['data' => [$name => ['a' => 1]]]);
    }

    public function testRenderTagAttributesValidatesNamesWithoutFalsePositives(): void
    {
        $this->assertEquals(
            ' name="Items[O&#039;Brien][qty]"',
            Html::renderTagAttributes(['name' => "Items[O'Brien][qty]"]),
            'Quote in value position must stay encoded, not rejected.'
        );
        $this->assertEquals(
            ' data-0="zero"',
            Html::renderTagAttributes(['data' => ['zero']]),
            'Numeric data sub-key must be allowed.'
        );
        $this->assertEquals(
            ' xml:lang="en"',
            Html::renderTagAttributes(['xml:lang' => 'en']),
            'Colon in name must be allowed.'
        );
        $this->assertEquals(
            ' @click="onClick" :class="classes"',
            Html::renderTagAttributes(['@click' => 'onClick', ':class' => 'classes']),
            'Vue-style shorthand names must be allowed.'
        );
        $this->assertEquals(
            ' aria-labelledby="label-1"',
            Html::renderTagAttributes(['aria' => ['labelledby' => 'label-1']]),
            'Aria sub-key must be allowed.'
        );
        $this->assertEquals(
            ' v-on:click.stop="handler"',
            Html::renderTagAttributes(['v-on:click.stop' => 'handler']),
            'Colon and dot in binding names must be allowed.'
        );
    }

    public function testRenderTagAttributesSkipsInvalidNameWhenValueRendersNothing(): void
    {
        self::assertSame(
            '',
            Html::renderTagAttributes(['x onclick=alert(1)' => null]),
            "'null' value must skip rendering and name validation.",
        );
        self::assertSame(
            '',
            Html::renderTagAttributes(['x onclick=alert(1)' => false]),
            "'false' value must skip rendering and name validation.",
        );
        self::assertSame(
            '',
            Html::renderTagAttributes(['data' => ['y onload=evil' => null]]),
            "'null' sub-value must skip rendering and name validation.",
        );
        self::assertSame(
            '',
            Html::renderTagAttributes(['data' => ['y onload=evil' => false]]),
            "'false' sub-value must skip rendering and name validation.",
        );
    }

    public function testAddCssClassIgnoresEmptyValues(): void
    {
        foreach ([null, false, '', ' '] as $empty) {
            $options = ['class' => 'base'];
            Html::addCssClass($options, $empty);
            $this->assertSame(['class' => 'base'], $options);

            $options = ['class' => 'base'];
            Html::addCssClass($options, [$empty, 'extra']);
            $this->assertSame(['class' => 'base extra'], $options);

            $options = ['class' => ['base']];
            Html::addCssClass($options, [$empty]);
            $this->assertSame(['class' => ['base']], $options);
        }
    }

    public function testAddCssClass(): void
    {
        $options = [];
        Html::addCssClass($options, 'test');
        $this->assertEquals(['class' => 'test'], $options);
        Html::addCssClass($options, 'test');
        $this->assertEquals(['class' => 'test'], $options);
        Html::addCssClass($options, 'test2');
        $this->assertEquals(['class' => 'test test2'], $options);
        Html::addCssClass($options, 'test');
        $this->assertEquals(['class' => 'test test2'], $options);
        Html::addCssClass($options, 'test2');
        $this->assertEquals(['class' => 'test test2'], $options);
        Html::addCssClass($options, 'test3');
        $this->assertEquals(['class' => 'test test2 test3'], $options);
        Html::addCssClass($options, 'test2');
        $this->assertEquals(['class' => 'test test2 test3'], $options);

        $options = [
            'class' => ['test'],
        ];
        Html::addCssClass($options, 'test2');
        $this->assertEquals(['class' => ['test', 'test2']], $options);
        Html::addCssClass($options, 'test2');
        $this->assertEquals(['class' => ['test', 'test2']], $options);
        Html::addCssClass($options, ['test3']);
        $this->assertEquals(['class' => ['test', 'test2', 'test3']], $options);

        $options = [
            'class' => 'test',
        ];
        Html::addCssClass($options, ['test1', 'test2']);
        $this->assertEquals(['class' => 'test test1 test2'], $options);
    }

    /**
     * @depends testAddCssClass
     */
    public function testMergeCssClass(): void
    {
        $options = [
            'class' => [
                'persistent' => 'test1',
            ],
        ];
        Html::addCssClass($options, ['persistent' => 'test2']);
        $this->assertEquals(['persistent' => 'test1'], $options['class']);
        Html::addCssClass($options, ['additional' => 'test2']);
        $this->assertEquals(['persistent' => 'test1', 'additional' => 'test2'], $options['class']);
    }

    public function testRemoveCssClass(): void
    {
        $options = ['class' => 'test test2 test3'];
        Html::removeCssClass($options, 'test2');
        $this->assertEquals(['class' => 'test test3'], $options);
        Html::removeCssClass($options, 'test2');
        $this->assertEquals(['class' => 'test test3'], $options);
        Html::removeCssClass($options, 'test');
        $this->assertEquals(['class' => 'test3'], $options);
        Html::removeCssClass($options, 'test3');
        $this->assertEquals([], $options);

        $options = ['class' => ['test', 'test2', 'test3']];
        Html::removeCssClass($options, 'test2');
        $this->assertEquals(['class' => ['test', 2 => 'test3']], $options);
        Html::removeCssClass($options, 'test');
        Html::removeCssClass($options, 'test3');
        $this->assertEquals([], $options);

        $options = [
            'class' => 'test test1 test2',
        ];
        Html::removeCssClass($options, ['test1', 'test2']);
        $this->assertEquals(['class' => 'test'], $options);
    }

    public function testCssStyleFromArray(): void
    {
        $this->assertEquals('width: 100px; height: 200px;', Html::cssStyleFromArray([
            'width' => '100px',
            'height' => '200px',
        ]));
        $this->assertNull(Html::cssStyleFromArray([]));
    }

    public function testCssStyleToArray(): void
    {
        $this->assertEquals([
            'width' => '100px',
            'height' => '200px',
        ], Html::cssStyleToArray('width: 100px; height: 200px;'));
        $this->assertEquals([], Html::cssStyleToArray('  '));
    }

    public function testAddCssStyle(): void
    {
        $options = ['style' => 'width: 100px; height: 200px;'];
        Html::addCssStyle($options, 'width: 110px; color: red;');
        $this->assertEquals('width: 110px; height: 200px; color: red;', $options['style']);

        $options = ['style' => 'width: 100px; height: 200px;'];
        Html::addCssStyle($options, ['width' => '110px', 'color' => 'red']);
        $this->assertEquals('width: 110px; height: 200px; color: red;', $options['style']);

        $options = ['style' => 'width: 100px; height: 200px;'];
        Html::addCssStyle($options, 'width: 110px; color: red;', false);
        $this->assertEquals('width: 100px; height: 200px; color: red;', $options['style']);

        $options = [];
        Html::addCssStyle($options, 'width: 110px; color: red;');
        $this->assertEquals('width: 110px; color: red;', $options['style']);

        $options = [];
        Html::addCssStyle($options, 'width: 110px; color: red;', false);
        $this->assertEquals('width: 110px; color: red;', $options['style']);

        $options = [
            'style' => [
                'width' => '100px',
            ],
        ];
        Html::addCssStyle($options, ['color' => 'red'], false);
        $this->assertEquals('width: 100px; color: red;', $options['style']);
    }

    public function testRemoveCssStyle(): void
    {
        $options = ['style' => 'width: 110px; height: 200px; color: red;'];
        Html::removeCssStyle($options, 'width');
        $this->assertEquals('height: 200px; color: red;', $options['style']);
        Html::removeCssStyle($options, ['height']);
        $this->assertEquals('color: red;', $options['style']);
        Html::removeCssStyle($options, ['color', 'background']);
        $this->assertNull($options['style']);

        $options = [];
        Html::removeCssStyle($options, ['color', 'background']);
        $this->assertNotTrue(array_key_exists('style', $options));
        $options = [
            'style' => [
                'color' => 'red',
                'width' => '100px',
            ],
        ];
        Html::removeCssStyle($options, ['color']);
        $this->assertEquals('width: 100px;', $options['style']);
    }

    public function testBooleanAttributes(): void
    {
        $this->assertEquals('<input type="email" name="mail">', Html::input('email', 'mail', null, ['required' => false]));
        $this->assertEquals('<input type="email" name="mail" required>', Html::input('email', 'mail', null, ['required' => true]));
        $this->assertEquals('<input type="email" name="mail" required="hi">', Html::input('email', 'mail', null, ['required' => 'hi']));
    }

    public function testDataAttributes(): void
    {
        $this->assertEquals('<link src="xyz" aria-a="1" aria-b="c">', Html::tag('link', '', ['src' => 'xyz', 'aria' => ['a' => 1, 'b' => 'c']]));
        $this->assertEquals('<link src="xyz" data-a="1" data-b="c">', Html::tag('link', '', ['src' => 'xyz', 'data' => ['a' => 1, 'b' => 'c']]));
        $this->assertEquals('<link src="xyz" ng-a="1" ng-b="c">', Html::tag('link', '', ['src' => 'xyz', 'ng' => ['a' => 1, 'b' => 'c']]));
        $this->assertEquals('<link src="xyz" data-ng-a="1" data-ng-b="c">', Html::tag('link', '', ['src' => 'xyz', 'data-ng' => ['a' => 1, 'b' => 'c']]));
        $this->assertEquals('<link src=\'{"a":1,"b":"It\\u0027s"}\'>', Html::tag('link', '', ['src' => ['a' => 1, 'b' => "It's"]]));
    }

    protected function getDataItems()
    {
        return [
            'value1' => 'text1',
            'value2' => 'text2',
        ];
    }

    protected function getDataItems2()
    {
        return [
            'value1<>' => 'text1<>',
            'value  2' => 'text  2',
        ];
    }

    protected function getDataItems3()
    {
        return [
            'zero',
            'one',
            'value3' => 'text3',
        ];
    }

    /**
     * Data provider for [[testActiveTextInput()]].
     * @return array test data
     */
    public static function dataProviderActiveTextInput(): array
    {
        return [
            [
                'some text',
                [],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="some text">',
            ],
            [
                '',
                [
                    'maxlength' => true,
                ],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="100">',
            ],
            [
                '',
                [
                    'maxlength' => 99,
                ],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="99">',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveTextInput
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActiveTextInput($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->name = $value;
        $this->assertEquals($expectedHtml, Html::activeTextInput($model, 'name', $options));
    }

    public static function dataProviderActiveInputArrayValue(): array
    {
        return [
            'text' => ['activeTextInput', '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="">'],
            'password' => ['activePasswordInput', '<input type="password" id="htmltestmodel-name" name="HtmlTestModel[name]" value="">'],
            'hidden' => ['activeHiddenInput', '<input type="hidden" id="htmltestmodel-name" name="HtmlTestModel[name]" value="">'],
        ];
    }

    /**
     * @dataProvider dataProviderActiveInputArrayValue
     */
    public function testActiveInputRendersEmptyForArrayValue($method, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->setAttributes(['name' => ['tampered@example.com']], false);
        $this->assertSame($expectedHtml, Html::$method($model, 'name'));
    }

    public function testInputRendersEmptyForArrayValue(): void
    {
        $this->assertSame(
            '<input type="text" name="n" value="">',
            Html::input('text', 'n', ['tampered@example.com'])
        );
    }

    /**
     * Data provider for [[testActiveTextInputMaxLength]].
     * @return array test data
     */
    public static function dataProviderActiveTextInputMaxLength(): array
    {
        return [
            [
                'some text',
                [],
                '<input type="text" id="htmltestmodel-title" name="HtmlTestModel[title]" value="some text">',
                '<input type="text" id="htmltestmodel-alias" name="HtmlTestModel[alias]" value="some text">',
            ],
            [
                '',
                [
                    'maxlength' => true,
                ],
                '<input type="text" id="htmltestmodel-title" name="HtmlTestModel[title]" value="" maxlength="10">',
                '<input type="text" id="htmltestmodel-alias" name="HtmlTestModel[alias]" value="" maxlength="20">',
            ],
            [
                '',
                [
                    'maxlength' => 99,
                ],
                '<input type="text" id="htmltestmodel-title" name="HtmlTestModel[title]" value="" maxlength="99">',
                '<input type="text" id="htmltestmodel-alias" name="HtmlTestModel[alias]" value="" maxlength="99">',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveTextInputMaxLength
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtmlForTitle
     * @param string $expectedHtmlForAlias
     */
    public function testActiveTextInputMaxLength($value, array $options, $expectedHtmlForTitle, $expectedHtmlForAlias): void
    {
        $model = new HtmlTestModel();
        $model->title = $value;
        $model->alias = $value;
        $this->assertEquals($expectedHtmlForTitle, Html::activeInput('text', $model, 'title', $options));
        $this->assertEquals($expectedHtmlForAlias, Html::activeInput('text', $model, 'alias', $options));
    }

    /**
     * Data provider for [[testActivePasswordInput()]].
     * @return array test data
     */
    public static function dataProviderActivePasswordInput(): array
    {
        return [
            [
                'some text',
                [],
                '<input type="password" id="htmltestmodel-name" name="HtmlTestModel[name]" value="some text">',
            ],
            [
                '',
                [
                    'maxlength' => true,
                ],
                '<input type="password" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="100">',
            ],
            [
                '',
                [
                    'maxlength' => 99,
                ],
                '<input type="password" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="99">',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActivePasswordInput
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActivePasswordInput($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->name = $value;
        $this->assertEquals($expectedHtml, Html::activePasswordInput($model, 'name', $options));
    }

    /**
     * Data provider for [[testActiveInputTypeText]].
     * @return array test data
     */
    public static function dataProviderActiveInputTypeText(): array
    {
        return [
            [
                'some text',
                [],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="some text">',
            ],
            [
                '',
                [
                    'maxlength' => true,
                ],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="100">',
            ],
            [
                '',
                [
                    'maxlength' => 99,
                ],
                '<input type="text" id="htmltestmodel-name" name="HtmlTestModel[name]" value="" maxlength="99">',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveInputTypeText
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActiveInputTypeText($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->name = $value;
        $this->assertEquals($expectedHtml, Html::activeInput('text', $model, 'name', $options));
    }

    public static function errorSummaryDataProvider(): array
    {
        return [
            [
                'ok',
                [],
                '<div style="display:none"><p>Please fix the following errors:</p><ul></ul></div>',
            ],
            [
                'ok',
                ['header' => 'Custom header', 'footer' => 'Custom footer', 'style' => 'color: red'],
                '<div style="color: red; display:none">Custom header<ul></ul>Custom footer</div>',
            ],
            [
                str_repeat('long_string', 60),
                [],
                '<div><p>Please fix the following errors:</p><ul><li>Name should contain at most 100 characters.</li></ul></div>',
            ],
            [
                'not_an_integer',
                [],
                '<div><p>Please fix the following errors:</p><ul><li>Error message. Here are some chars: &lt; &gt;</li></ul></div>',
                function (DynamicModel $model) {
                    $model->addError('name', 'Error message. Here are some chars: < >');
                },
            ],
            [
                'not_an_integer',
                ['encode' => false],
                '<div><p>Please fix the following errors:</p><ul><li>Error message. Here are some chars: < ></li></ul></div>',
                function (DynamicModel $model) {
                    $model->addError('name', 'Error message. Here are some chars: < >');
                },
            ],
            [
                str_repeat('long_string', 60),
                [],
                '<div><p>Please fix the following errors:</p><ul><li>Error message. Here are some chars: &lt; &gt;</li></ul></div>',
                function (DynamicModel $model) {
                    $model->addError('name', 'Error message. Here are some chars: < >');
                },
            ],
            [
                'not_an_integer',
                ['showAllErrors' => true],
                '<div><p>Please fix the following errors:</p><ul><li>Error message. Here are some chars: &lt; &gt;</li>
<li>Error message. Here are even more chars: &quot;&quot;</li></ul></div>',
                function (DynamicModel $model) {
                    $model->addError('name', 'Error message. Here are some chars: < >');
                    $model->addError('name', 'Error message. Here are even more chars: ""');
                },
            ],
            [
                'empty_class',
                ['emptyClass' => 'd-none'],
                '<div class="d-none"><p>Please fix the following errors:</p><ul></ul></div>',
            ],
        ];
    }

    /**
     * @dataProvider errorSummaryDataProvider
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtml
     * @param Closure $beforeValidate
     */
    public function testErrorSummary($value, array $options, $expectedHtml, $beforeValidate = null): void
    {
        $model = new HtmlTestModel();
        $model->name = $value;
        if ($beforeValidate !== null) {
            call_user_func($beforeValidate, $model);
        }
        $model->validate(null, false);

        $this->assertEqualsWithoutLE($expectedHtml, Html::errorSummary($model, $options));
    }

    public function testError(): void
    {
        $model = new HtmlTestModel();
        $model->validate();
        $this->assertEquals(
            '<div>Name cannot be blank.</div>',
            Html::error($model, 'name'),
            'Default error message after calling $model->getFirstError()'
        );

        $this->assertEquals(
            '<div>this is custom error message</div>',
            Html::error($model, 'name', ['errorSource' => [$model, 'customError']]),
            'Custom error message generated by callback'
        );
        $this->assertEquals(
            '<div>Error in yiiunit\framework\helpers\stubs\HtmlTestModel - name</div>',
            Html::error($model, 'name', ['errorSource' => function ($model, $attribute) {
                return 'Error in ' . get_class($model) . ' - ' . $attribute;
            }]),
            'Custom error message generated by closure'
        );
    }

    /**
     * @testWith ["types[1]"]
     *           ["[0]types[1]"]
     *
     * @param string $attribute
     */
    public function testErrorSourceReceivesBaseAttributeName($attribute): void
    {
        $model = new HtmlTestModel();
        $model->addError('types[1]', 'Invalid type');

        $html = Html::error($model, $attribute, ['errorSource' => function ($model, $attribute) {
            return $attribute;
        }]);

        $this->assertSame('<div>types</div>', $html);
    }

    /**
     * Test that attributes that output same errors, return unique message error
     * @see https://github.com/yiisoft/yii2/pull/15859
     */
    public function testCollectError(): void
    {
        $model = new DynamicModel(['attr1', 'attr2']);

        $model->addError('attr1', 'error1');
        $model->addError('attr1', 'error2');
        $model->addError('attr2', 'error1');

        $this->assertEquals(
            '<div><p>Please fix the following errors:</p><ul><li>error1</li>
<li>error2</li></ul></div>',
            Html::errorSummary($model, ['showAllErrors' => true])
        );
    }

    /**
     * Data provider for [[testActiveTextArea()]].
     * @return array test data
     */
    public static function dataProviderActiveTextArea(): array
    {
        return [
            [
                'some text',
                [],
                '<textarea id="htmltestmodel-description" name="HtmlTestModel[description]">some text</textarea>',
            ],
            [
                'some text',
                [
                    'maxlength' => true,
                ],
                '<textarea id="htmltestmodel-description" name="HtmlTestModel[description]" maxlength="500">some text</textarea>',
            ],
            [
                'some text',
                [
                    'maxlength' => 99,
                ],
                '<textarea id="htmltestmodel-description" name="HtmlTestModel[description]" maxlength="99">some text</textarea>',
            ],
            [
                'some text',
                [
                    'value' => 'override text',
                ],
                '<textarea id="htmltestmodel-description" name="HtmlTestModel[description]">override text</textarea>',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveTextArea
     *
     * @param string $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActiveTextArea($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->description = $value;
        $this->assertEquals($expectedHtml, Html::activeTextarea($model, 'description', $options));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/10078
     */
    public function testCsrfDisable(): void
    {
        Yii::$app->request->enableCsrfValidation = true;
        Yii::$app->request->cookieValidationKey = 'foobar';

        $csrfForm = Html::beginForm('/index.php', 'post', ['id' => 'mycsrfform']);
        $this->assertEquals(
            '<form id="mycsrfform" action="/index.php" method="post">'
            . "\n" . '<input type="hidden" name="_csrf" value="' . Yii::$app->request->getCsrfToken() . '">',
            $csrfForm
        );

        $noCsrfForm = Html::beginForm('/index.php', 'post', ['csrf' => false, 'id' => 'myform']);
        $this->assertEquals('<form id="myform" action="/index.php" method="post">', $noCsrfForm);
    }

    /**
     * Data provider for [[testActiveRadio()]].
     * @return array test data
     */
    public static function dataProviderActiveRadio(): array
    {
        return [
            [
                true,
                [],
                '<input type="hidden" name="HtmlTestModel[radio]" value="0"><label><input type="radio" id="htmltestmodel-radio" name="HtmlTestModel[radio]" value="1" checked> Radio</label>',
            ],
            [
                true,
                ['uncheck' => false],
                '<label><input type="radio" id="htmltestmodel-radio" name="HtmlTestModel[radio]" value="1" checked> Radio</label>',
            ],
            [
                true,
                ['label' => false],
                '<input type="hidden" name="HtmlTestModel[radio]" value="0"><input type="radio" id="htmltestmodel-radio" name="HtmlTestModel[radio]" value="1" checked>',
            ],
            [
                true,
                ['uncheck' => false, 'label' => false],
                '<input type="radio" id="htmltestmodel-radio" name="HtmlTestModel[radio]" value="1" checked>',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveRadio
     *
     * @param bool $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActiveRadio($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->radio = $value;
        $this->assertEquals($expectedHtml, Html::activeRadio($model, 'radio', $options));
    }

    /**
     * Data provider for [[testActiveCheckbox()]].
     * @return array test data
     */
    public static function dataProviderActiveCheckbox(): array
    {
        return [
            [
                true,
                [],
                '<input type="hidden" name="HtmlTestModel[checkbox]" value="0"><label><input type="checkbox" id="htmltestmodel-checkbox" name="HtmlTestModel[checkbox]" value="1" checked> Checkbox</label>',
            ],
            [
                true,
                ['uncheck' => false],
                '<label><input type="checkbox" id="htmltestmodel-checkbox" name="HtmlTestModel[checkbox]" value="1" checked> Checkbox</label>',
            ],
            [
                true,
                ['label' => false],
                '<input type="hidden" name="HtmlTestModel[checkbox]" value="0"><input type="checkbox" id="htmltestmodel-checkbox" name="HtmlTestModel[checkbox]" value="1" checked>',
            ],
            [
                true,
                ['uncheck' => false, 'label' => false],
                '<input type="checkbox" id="htmltestmodel-checkbox" name="HtmlTestModel[checkbox]" value="1" checked>',
            ],
        ];
    }

    /**
     * @dataProvider dataProviderActiveCheckbox
     *
     * @param bool $value
     * @param array $options
     * @param string $expectedHtml
     */
    public function testActiveCheckbox($value, array $options, $expectedHtml): void
    {
        $model = new HtmlTestModel();
        $model->checkbox = $value;
        $this->assertEquals($expectedHtml, Html::activeCheckbox($model, 'checkbox', $options));
    }

    /**
     * Data provider for [[testAttributeNameValidation()]].
     * @return array test data
     */
    public static function validAttributeNamesProvider(): array
    {
        $data = [
            ['asd]asdf.asdfa[asdfa', 'asdf.asdfa'],
            ['a', 'a'],
            ['[0]a', 'a'],
            ['a[0]', 'a'],
            ['[0]a[0]', 'a'],
            ['[0]a.[0]', 'a.'],
            ['ä', 'ä'],
            ['ä', 'ä'],
            ['asdf]öáöio..[asdfasdf', 'öáöio..'],
            ['öáöio', 'öáöio'],
            ['[0]test.ööößß.d', 'test.ööößß.d'],
            ['ИІК', 'ИІК'],
            [']ИІК[', 'ИІК'],
            ['[0]ИІК[0]', 'ИІК'],
        ];

        return $data;
    }

    /**
     * Data provider for [[testAttributeNameValidation()]].
     * @return array test data
     */
    public static function invalidAttributeNamesProvider(): array
    {
        return [
            ['. ..'],
            ['a +b'],
            ['a,b'],
        ];
    }

    /**
     * @dataProvider validAttributeNamesProvider
     *
     * @param string $name
     * @param string $expected
     */
    public function testAttributeNameValidation($name, $expected): void
    {
        $this->assertEquals($expected, Html::getAttributeName($name));
    }

    /**
     * @dataProvider invalidAttributeNamesProvider
     *
     * @param string $name
     */
    public function testAttributeNameException($name): void
    {
        $this->expectException('yii\base\InvalidArgumentException');

        Html::getAttributeName($name);
    }

    /**
     * Data provider for [[testGetAttributeErrorKey()]].
     * @return array test data
     */
    public static function attributeErrorKeyProvider(): array
    {
        return [
            'plain' => ['types', 'types', 'types'],
            'tabular' => ['[0]types', 'types', 'types'],
            'indexed with error' => ['types[1]', 'types[1]', 'types[1]'],
            'tabular indexed with error' => ['[0]types[1]', 'types[1]', 'types[1]'],
            'indexed without error' => ['types[1]', null, 'types'],
            'sibling index without error' => ['types[2]', 'types[1]', 'types'],
        ];
    }

    /**
     * @dataProvider attributeErrorKeyProvider
     *
     * @param string $attribute
     * @param string|null $errorKey
     * @param string $expected
     */
    public function testGetAttributeErrorKey($attribute, $errorKey, $expected): void
    {
        $model = new HtmlTestModel();
        if ($errorKey !== null) {
            $model->addError($errorKey, 'Invalid type');
        }

        $this->assertSame($expected, Html::getAttributeErrorKey($model, $attribute));
    }

    /**
     * @dataProvider invalidAttributeNamesProvider
     *
     * @param string $attribute
     */
    public function testGetAttributeErrorKeyException($attribute): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name must contain word characters only.');

        Html::getAttributeErrorKey(new HtmlTestModel(), $attribute);
    }

    public function testActiveFileInput(): void
    {
        $expected = '<input type="hidden" name="foo" value=""><input type="file" id="htmltestmodel-types" name="foo">';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['name' => 'foo']);
        $this->assertEqualsWithoutLE($expected, $actual);

        $expected = '<input type="hidden" name="foo" value="" disabled><input type="file" id="htmltestmodel-types" name="foo" disabled>';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['name' => 'foo', 'disabled' => true]);
        $this->assertEqualsWithoutLE($expected, $actual);

        $expected = '<input type="hidden" id="specific-id" name="foo" value=""><input type="file" id="htmltestmodel-types" name="foo">';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['name' => 'foo', 'hiddenOptions' => ['id' => 'specific-id']]);
        $this->assertEqualsWithoutLE($expected, $actual);

        $expected = '<input type="hidden" id="specific-id" name="HtmlTestModel[types]" value=""><input type="file" id="htmltestmodel-types" name="HtmlTestModel[types]">';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['hiddenOptions' => ['id' => 'specific-id']]);
        $this->assertEqualsWithoutLE($expected, $actual);

        $expected = '<input type="hidden" name="HtmlTestModel[types]" value=""><input type="file" id="htmltestmodel-types" name="HtmlTestModel[types]">';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['hiddenOptions' => []]);
        $this->assertEqualsWithoutLE($expected, $actual);

        $expected = '<input type="hidden" name="foo" value=""><input type="file" id="htmltestmodel-types" name="foo">';
        $model = new HtmlTestModel();
        $actual = Html::activeFileInput($model, 'types', ['name' => 'foo', 'hiddenOptions' => []]);
        $this->assertEqualsWithoutLE($expected, $actual);
    }

    public function testGetAttributeValueInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name must contain word characters only.');

        $model = new HtmlTestModel();
        Html::getAttributeValue($model, '-');
    }

    public function testGetAttributeValue(): void
    {
        $model = new HtmlTestModel();

        $expected = null;
        $actual = Html::getAttributeValue($model, 'types');
        $this->assertSame($expected, $actual);

        $activeRecord = $this->getMockBuilder('yii\\db\\ActiveRecordInterface')->getMock();
        $activeRecord->method('getPrimaryKey')->willReturn(1);
        $model->types = $activeRecord;

        $expected = 1;
        $actual = Html::getAttributeValue($model, 'types');
        $this->assertSame($expected, $actual);

        $model->types = [
            $activeRecord,
        ];

        $expected = [1];
        $actual = Html::getAttributeValue($model, 'types');
        $this->assertSame($expected, $actual);
    }

    public function testGetInputNameInvalidArgumentExceptionAttribute(): void
    {
        $model = new HtmlTestModel();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Attribute name must contain word characters only.');

        Html::getInputName($model, '-');
    }

    public function testGetInputNameInvalidArgumentExceptionFormName(): void
    {
        $model = $this->getMockBuilder('yii\\base\\Model')->getMock();
        $model->method('formName')->willReturn('');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be empty for tabular inputs.');

        Html::getInputName($model, '[foo]bar');
    }

    public function testGetInputName(): void
    {
        $model = $this->getMockBuilder('yii\\base\\Model')->getMock();
        $model->method('formName')->willReturn('');
        $expected = 'types';
        $actual = Html::getInputName($model, 'types');
        $this->assertSame($expected, $actual);
    }

    /**
     * @dataProvider getInputIdDataProvider
     */
    public function testGetInputId($attributeName, $inputIdExpected): void
    {
        $model = new DynamicModel();
        $model->defineAttribute($attributeName);

        $inputIdActual = Html::getInputId($model, $attributeName);

        $this->assertSame($inputIdExpected, $inputIdActual);
    }

    /**
     * @dataProvider getInputIdByNameDataProvider
     */
    public function testGetInputIdByName($attributeName, $inputIdExpected): void
    {
        $model = new DynamicModel();
        $model->defineAttribute($attributeName);
        $inputNameActual = Html::getInputName($model, $attributeName);
        $inputIdActual = Html::getInputIdByName($inputNameActual);

        $this->assertSame($inputIdExpected, $inputIdActual);
    }

    public function testEscapeJsRegularExpression(): void
    {
        $expected = '/[a-z0-9-]+/';
        $actual = Html::escapeJsRegularExpression('([a-z0-9-]+)');
        $this->assertSame($expected, $actual);

        $expected = '/([a-z0-9-]+)/gim';
        $actual = Html::escapeJsRegularExpression('/([a-z0-9-]+)/Ugimex');
        $this->assertSame($expected, $actual);

        // Make sure that just allowed REGEX modifiers remain after the escaping
        $expected = '/([a-z0-9-]+)/ugim';
        $actual = Html::escapeJsRegularExpression('/([a-z0-9-]+)/dugimex');
        $this->assertSame($expected, $actual);
    }

    /**
     * Bracket style delimiters are closed by the matching bracket, so an unrelated occurrence of the opening
     * one must not be treated as the end of the pattern.
     *
     * @see https://github.com/yiisoft/yii2/issues/20456
     *
     * @dataProvider dataEscapeJsRegularExpressionBracketStyleDelimiters
     */
    public function testEscapeJsRegularExpressionBracketStyleDelimiters(string $expected, string $regexp): void
    {
        $this->assertSame($expected, Html::escapeJsRegularExpression($regexp));
    }

    public static function dataEscapeJsRegularExpressionBracketStyleDelimiters(): array
    {
        return [
            ['/^\d{3}$/', '{^\d{3}$}'],
            ['/^(\d+)(\.\d+)?$/', '(^(\d+)(\.\d+)?$)'],
            ['/^[a-z]+$/i', '<^[a-z]+$>i'],
            ['/^[a-z]+$/', '[^[a-z]+$]'],
            ['/^a\/b$/', '{^a/b$}'],
        ];
    }

    /**
     * A JavaScript `\u` escape takes exactly four hex digits, so the PCRE ones have to be padded.
     *
     * @see https://github.com/yiisoft/yii2/issues/20322
     *
     * @dataProvider dataEscapeJsRegularExpressionHexEscapes
     */
    public function testEscapeJsRegularExpressionHexEscapes(string $expected, string $regexp): void
    {
        $this->assertSame($expected, Html::escapeJsRegularExpression($regexp));
    }

    public static function dataEscapeJsRegularExpressionHexEscapes(): array
    {
        return [
            ['/^[\u0000-\u00FF]{8,72}$/', '/^[\x00-\xFF]{8,72}$/'],
            ['/^[\u00A1-\u00FE]{2}$/u', '/^[\x{A1}-\x{FE}]{2}$/u'],
            ['/\u0000\u000A/', '/\x{0}\x{a}/'],
            // without braces PCRE reads at most two hex digits, the rest stays literal
            ['/\u0041abc/', '/\x41abc/'],
            // code points above the BMP can only be expressed with the `\u{...}` form
            ['/[\u{1F600}-\u{1F64F}]/u', '/[\x{1F600}-\x{1F64F}]/u'],
        ];
    }

    public function testActiveDropDownList(): void
    {
        $expected = <<<'HTML'
<input type="hidden" name="HtmlTestModel[types]" value=""><select id="htmltestmodel-types" name="HtmlTestModel[types][]" multiple="true" size="4">

</select>
HTML;
        $model = new HtmlTestModel();
        $actual = Html::activeDropDownList($model, 'types', [], ['multiple' => 'true']);
        $this->assertEqualsWithoutLE($expected, $actual);
    }

    public function testActiveRadioList(): void
    {
        $model = new HtmlTestModel();

        $expected = <<<'HTML'
<input type="hidden" name="HtmlTestModel[types]" value=""><div id="htmltestmodel-types"><label><input type="radio" name="HtmlTestModel[types]" value="0"> foo</label></div>
HTML;
        $actual = Html::activeRadioList($model, 'types', ['foo']);
        $this->assertEqualsWithoutLE($expected, $actual);
    }

    public function testActiveCheckboxList(): void
    {
        $model = new HtmlTestModel();

        $expected = <<<'HTML'
<input type="hidden" name="HtmlTestModel[types]" value=""><div id="htmltestmodel-types"><label><input type="checkbox" name="HtmlTestModel[types][]" value="0"> foo</label></div>
HTML;
        $actual = Html::activeCheckboxList($model, 'types', ['foo']);
        $this->assertEqualsWithoutLE($expected, $actual);
    }

    public function testActiveCheckboxListOptions(): void
    {
        $model = new HtmlTestModel();

        $expected = <<<'HTML'
<input type="hidden" name="foo" value=""><div id="htmltestmodel-types"><label><input type="checkbox" name="foo[]" value="0" checked> foo</label></div>
HTML;
        $actual = Html::activeCheckboxList($model, 'types', ['foo'], ['name' => 'foo', 'value' => 0]);
        $this->assertEqualsWithoutLE($expected, $actual);
    }

    public function testActiveTextInputPlaceholderFillFromModel(): void
    {
        $model = new HtmlTestModel();

        $html = Html::activeTextInput($model, 'name', ['placeholder' => true]);

        $this->assertStringContainsString('placeholder="Name"', $html);
    }

    public function testActiveTextInputCustomPlaceholder(): void
    {
        $model = new HtmlTestModel();

        $html = Html::activeTextInput($model, 'name', ['placeholder' => 'Custom placeholder']);

        $this->assertStringContainsString('placeholder="Custom placeholder"', $html);
    }

    public function testActiveTextInputPlaceholderFillFromModelTabular(): void
    {
        $model = new HtmlTestModel();

        $html = Html::activeTextInput($model, '[0]name', ['placeholder' => true]);

        $this->assertStringContainsString('placeholder="Name"', $html);
    }

    public function testOverrideSetActivePlaceholder(): void
    {
        $model = new HtmlTestModel();

        $html = MyHtml::activeTextInput($model, 'name', ['placeholder' => true]);

        $this->assertStringContainsString('placeholder="My placeholder: Name"', $html);
    }

    public static function getInputIdDataProvider(): array
    {
        return [
            [
                'foo',
                'dynamicmodel-foo',
            ],
            [
                'FooBar',
                'dynamicmodel-foobar',
            ],
            [
                'Foo_Bar',
                'dynamicmodel-foo_bar',
            ],
            [
                'foo[]',
                'dynamicmodel-foo',
            ],
            [
                'foo[bar][baz]',
                'dynamicmodel-foo-bar-baz',
            ],

            [
                'foo.bar',
                'dynamicmodel-foo-bar',
            ],
            [
                'bild_groß_dateiname',
                'dynamicmodel-bild_groß_dateiname',
            ],
            [
                'ФуБарБаз',
                'dynamicmodel-фубарбаз',
            ],
        ];
    }

    public static function getInputIdByNameDataProvider(): array
    {
        return [
            [
                'foo',
                'dynamicmodel-foo',
            ],
            [
                'FooBar',
                'dynamicmodel-foobar',
            ],
            [
                'Foo_Bar',
                'dynamicmodel-foo_bar',
            ],
            [
                'foo[]',
                'dynamicmodel-foo',
            ],
            [
                'foo[bar][baz]',
                'dynamicmodel-foo-bar-baz',
            ],

            [
                'foo.bar',
                'dynamicmodel-foo-bar',
            ],
            [
                'bild_groß_dateiname',
                'dynamicmodel-bild_groß_dateiname',
            ],
            [
                'ФуБарБаз',
                'dynamicmodel-фубарбаз',
            ],
        ];
    }
}
