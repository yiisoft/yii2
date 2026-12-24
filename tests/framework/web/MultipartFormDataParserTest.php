<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\web;

use yii\web\MultipartFormDataParser;
use yiiunit\TestCase;

/**
 * @group web
 */
class MultipartFormDataParserTest extends TestCase
{
    public function testParseWithBoundaryFollowedByAdditionalParameters(): void
    {
        $parser = new MultipartFormDataParser();

        $boundary = '---------------------------22472926011618';
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\n\r\ntest-title";
        $rawBody .= "\r\n--{$boundary}--";

        foreach (
            [
                'multipart/form-data; boundary=' . $boundary . '; charset=utf-8',
                'multipart/form-data; boundary="' . $boundary . '"; charset=utf-8',
                'multipart/form-data; x-boundary=wrong; boundary=' . $boundary,
                'multipart/form-data; foo="a; boundary=wrong"; boundary=' . $boundary,
                'multipart/form-data; charset="boundary=abc"; boundary=' . $boundary,
                'multipart/form-data; charset="boundary=abc"; boundary="' . $boundary . '"',
            ] as $contentType
        ) {
            $bodyParams = $parser->parse($rawBody, $contentType);
            $this->assertSame(['title' => 'test-title'], $bodyParams, 'Content-Type: ' . $contentType);
        }
    }

    public function testParseWithoutBoundary(): void
    {
        $parser = new MultipartFormDataParser();

        $this->assertSame([], $parser->parse("--irrelevant\r\n\r\ndata", 'multipart/form-data'));
        $this->assertSame([], $parser->parse('--irrelevant', 'multipart/form-data; boundary='));
        $this->assertSame([], $parser->parse('--irrelevant', 'multipart/form-data; boundary=""'));
        $this->assertSame([], $parser->parse('--irrelevant', 'multipart/form-data; boundary=""; charset=utf-8'));
    }

    public function testParse(): void
    {
        if (defined('HHVM_VERSION')) {
            static::markTestSkipped('Can not test on HHVM because it does not support proper handling of the temporary files.');
        }

        $parser = new MultipartFormDataParser();

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\n\r\ntest-title";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[name]\"\r\n\r\ntest-name";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"someFile\"; filename=\"some-file.txt\"\nContent-Type: text/plain\r\n\r\nsome file content";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[file]\"; filename=\"item-file.txt\"\nContent-Type: text/plain\r\n\r\nitem file content";
        $rawBody .= "\r\n--{$boundary}--";

        $bodyParams = $parser->parse($rawBody, $contentType);

        $expectedBodyParams = [
            'title' => 'test-title',
            'Item' => [
                'name' => 'test-name',
            ],
        ];
        $this->assertEquals($expectedBodyParams, $bodyParams);

        $this->assertNotEmpty($_FILES['someFile']);
        $this->assertEquals(UPLOAD_ERR_OK, $_FILES['someFile']['error']);
        $this->assertEquals('some-file.txt', $_FILES['someFile']['name']);
        $this->assertEquals('text/plain', $_FILES['someFile']['type']);
        $this->assertStringEqualsFile($_FILES['someFile']['tmp_name'], 'some file content');

        $this->assertNotEmpty($_FILES['Item']);
        $this->assertNotEmpty($_FILES['Item']['name']['file']);
        $this->assertEquals(UPLOAD_ERR_OK, $_FILES['Item']['error']['file']);
        $this->assertEquals('item-file.txt', $_FILES['Item']['name']['file']);
        $this->assertEquals('text/plain', $_FILES['Item']['type']['file']);
        $this->assertStringEqualsFile($_FILES['Item']['tmp_name']['file'], 'item file content');
    }

    public function testParseWithDoubleQuotes(): void
    {
        if (defined('HHVM_VERSION')) {
            static::markTestSkipped('Can not test on HHVM because it does not support proper handling of the temporary files.');
        }

        $parser = new MultipartFormDataParser();

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary="' . $boundary . '"';
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\n\r\ntest-title";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[name]\"\r\n\r\ntest-name";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"someFile\"; filename=\"some-file.txt\"\nContent-Type: text/plain\r\n\r\nsome file content";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[file]\"; filename=\"item-file.txt\"\nContent-Type: text/plain\r\n\r\nitem file content";
        $rawBody .= "\r\n--{$boundary}--";

        $bodyParams = $parser->parse($rawBody, $contentType);

        $expectedBodyParams = [
            'title' => 'test-title',
            'Item' => [
                'name' => 'test-name',
            ],
        ];
        $this->assertEquals($expectedBodyParams, $bodyParams);

        $this->assertNotEmpty($_FILES['someFile']);
        $this->assertEquals(UPLOAD_ERR_OK, $_FILES['someFile']['error']);
        $this->assertEquals('some-file.txt', $_FILES['someFile']['name']);
        $this->assertEquals('text/plain', $_FILES['someFile']['type']);
        $this->assertStringEqualsFile($_FILES['someFile']['tmp_name'], 'some file content');

        $this->assertNotEmpty($_FILES['Item']);
        $this->assertNotEmpty($_FILES['Item']['name']['file']);
        $this->assertEquals(UPLOAD_ERR_OK, $_FILES['Item']['error']['file']);
        $this->assertEquals('item-file.txt', $_FILES['Item']['name']['file']);
        $this->assertEquals('text/plain', $_FILES['Item']['type']['file']);
        $this->assertStringEqualsFile($_FILES['Item']['tmp_name']['file'], 'item file content');
    }

    /**
     * @depends testParse
     */
    public function testNotEmptyPost(): void
    {
        $parser = new MultipartFormDataParser();

        $_POST = [
            'name' => 'value',
        ];

        $bodyParams = $parser->parse('should not matter', 'multipart/form-data; boundary=---12345');
        $this->assertEquals($_POST, $bodyParams);
        $this->assertEquals([], $_FILES);
    }

    /**
     * @depends testParse
     */
    public function testNotEmptyFiles(): void
    {
        $parser = new MultipartFormDataParser();

        $_FILES = [
            'file' => [
                'name' => 'file.txt',
                'type' => 'text/plain',
            ],
        ];

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\ntest-title--{$boundary}--";

        $bodyParams = $parser->parse($rawBody, $contentType);
        $this->assertEquals([], $bodyParams);
    }

    /**
     * @depends testParse
     */
    public function testUploadFileMaxCount(): void
    {
        $parser = new MultipartFormDataParser();
        $parser->setUploadFileMaxCount(2);

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"firstFile\"; filename=\"first-file.txt\"\nContent-Type: text/plain\r\n\r\nfirst file content";
        $rawBody .= "--{$boundary}\nContent-Disposition: form-data; name=\"secondFile\"; filename=\"second-file.txt\"\nContent-Type: text/plain\r\n\r\nsecond file content";
        $rawBody .= "--{$boundary}\nContent-Disposition: form-data; name=\"thirdFile\"; filename=\"third-file.txt\"\nContent-Type: text/plain\r\n\r\nthird file content";
        $rawBody .= "--{$boundary}--";

        $parser->parse($rawBody, $contentType);
        $this->assertCount(2, $_FILES);
    }

    /**
     * @depends testParse
     */
    public function testUploadFileMaxSize(): void
    {
        $parser = new MultipartFormDataParser();
        $parser->setUploadFileMaxSize(20);

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"firstFile\"; filename=\"first-file.txt\"\nContent-Type: text/plain\r\n\r\nfirst file content";
        $rawBody .= "--{$boundary}\nContent-Disposition: form-data; name=\"secondFile\"; filename=\"second-file.txt\"\nContent-Type: text/plain\r\n\r\nsecond file content";
        $rawBody .= "--{$boundary}\nContent-Disposition: form-data; name=\"thirdFile\"; filename=\"third-file.txt\"\nContent-Type: text/plain\r\n\r\nthird file with too long file content";
        $rawBody .= "--{$boundary}--";

        $parser->parse($rawBody, $contentType);
        $this->assertCount(3, $_FILES);
        $this->assertEquals(UPLOAD_ERR_INI_SIZE, $_FILES['thirdFile']['error']);
    }

    public function testUploadFileAsArray(): void
    {
        $parser = new MultipartFormDataParser();

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"someFile[]\"; filename=\"some-file.txt\"\nContent-Type: text/plain\r\n\r\nsome file content";
        $rawBody .= "--{$boundary}--";

        $parser->parse($rawBody, $contentType);

        $this->assertNotEmpty($_FILES['someFile']);
        $this->assertEquals(UPLOAD_ERR_OK, $_FILES['someFile']['error'][0]);
        $this->assertEquals('some-file.txt', $_FILES['someFile']['name'][0]);
        $this->assertEquals('text/plain', $_FILES['someFile']['type'][0]);
        $this->assertStringEqualsFile($_FILES['someFile']['tmp_name'][0], 'some file content');
    }

    /**
     * @depends testNotEmptyPost
     * @depends testNotEmptyFiles
     */
    public function testForce(): void
    {
        $parser = new MultipartFormDataParser();
        $parser->force = true;

        $_POST = [
            'existingName' => 'value',
        ];
        /** @var array<string, mixed> $_FILES */
        $_FILES = [
            'existingFile' => [
                'name' => 'file.txt',
                'type' => 'text/plain',
            ],
        ];

        $boundary = '---------------------------22472926011618';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\n\r\ntest-title";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"someFile\"; filename=\"some-file.txt\"\nContent-Type: text/plain\r\n\r\nsome file content";
        $rawBody .= "\r\n--{$boundary}--";

        $bodyParams = $parser->parse($rawBody, $contentType);

        $expectedBodyParams = [
            'title' => 'test-title',
        ];
        $this->assertEquals($expectedBodyParams, $bodyParams);
        $this->assertNotEmpty($_FILES['someFile']);
        $this->assertFalse(isset($_FILES['existingFile']));
    }

    public function testParseUnicodeInFileName(): void
    {
        $unicodeName = 'х.jpg'; // this is Russian "х"

        $parser = new MultipartFormDataParser();

        $boundary = '---------------------------703835582829016869506105';
        $contentType = 'multipart/form-data; boundary=' . $boundary;
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"someFile\"; filename=\"$unicodeName\";\nContent-Type: image/jpeg\r\n\r\nsome file content";
        $rawBody .= "\r\n--{$boundary}--";

        $parser->parse($rawBody, $contentType);

        $this->assertNotEmpty($_FILES['someFile']);
        $this->assertSame($unicodeName, $_FILES['someFile']['name']);
    }

    public function testMaxInputNestingLevelDefaultsToIniSetting(): void
    {
        $parser = new MultipartFormDataParser();

        $this->assertSame(
            (int) ini_get('max_input_nesting_level'),
            $parser->getMaxInputNestingLevel(),
            "Default must match the 'max_input_nesting_level' ini setting.",
        );
    }

    public function testParseIgnoresValueExceedingMaxInputNestingLevel(): void
    {
        $parser = new MultipartFormDataParser();

        $parser->force = true;

        $parser->setMaxInputNestingLevel(3);

        $boundary = '---------------------------22472926011618';
        $contentType = "multipart/form-data; boundary={$boundary}";
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"title\"\r\n\r\ntest-title";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[a][b][c]\"\r\n\r\nallowed";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[a][b][c][d]\"\r\n\r\nignored";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Other[][][][]\"\r\n\r\nignored";
        $rawBody .= "\r\n--{$boundary}--";

        $this->assertSame(
            [
                'title' => 'test-title',
                'Item' => ['a' => ['b' => ['c' => 'allowed']]],
            ],
            $parser->parse($rawBody, $contentType),
            'Only fields within the nesting limit must be kept.',
        );
    }

    public function testParseIgnoresFileExceedingMaxInputNestingLevel(): void
    {
        $parser = new MultipartFormDataParser();

        $parser->force = true;

        $parser->setMaxInputNestingLevel(3);

        // array-style file names take one extra level for the file info attribute, as in `$_FILES` built by PHP
        $boundary = '---------------------------22472926011618';
        $contentType = "multipart/form-data; boundary={$boundary}";
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"Item[a][b]\"; filename=\"allowed.txt\"\nContent-Type: text/plain\r\n\r\nallowed";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Item[a][b][c]\"; filename=\"ignored.txt\"\nContent-Type: text/plain\r\n\r\nignored";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"Other[a][b][c]\"; filename=\"ignored.txt\"\nContent-Type: text/plain\r\n\r\nignored";
        $rawBody .= "\r\n--{$boundary}--";

        $parser->parse($rawBody, $contentType);

        $files = $_FILES;
        $_FILES = [];

        $this->assertSame(
            ['Item'],
            array_keys($files),
            'File exceeding the nesting limit must not be registered.',
        );
        $this->assertSame(
            ['a' => ['b' => 'allowed.txt']],
            $files['Item']['name'],
            'Only the allowed file must be kept.',
        );
    }

    public function testParseIgnoresDeeplyNestedNamesWithDefaultMaxInputNestingLevel(): void
    {
        $parser = new MultipartFormDataParser();

        $parser->force = true;

        $name = 'upload' . str_repeat('[a]', 60000);
        $boundary = '---------------------------22472926011618';
        $contentType = "multipart/form-data; boundary={$boundary}";
        $rawBody = "--{$boundary}\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\nvalue";
        $rawBody .= "\r\n--{$boundary}\nContent-Disposition: form-data; name=\"{$name}\"; filename=\"test.txt\"\nContent-Type: text/plain\r\n\r\nx";
        $rawBody .= "\r\n--{$boundary}--";

        $this->assertSame(
            [],
            $parser->parse($rawBody, $contentType),
            'Deeply nested value must be ignored.',
        );
        $this->assertSame(
            [],
            $_FILES,
            'Deeply nested file must be ignored.',
        );
    }
}
