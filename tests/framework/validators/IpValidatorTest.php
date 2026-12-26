<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use yii\validators\IpValidator;
use yii\validators\Validator;
use yiiunit\data\validators\models\FakedValidationModel;
use yiiunit\framework\validators\stubs\ViewStub;
use yiiunit\TestCase;

/**
 * @group validators
 */
class IpValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    protected function createValidatorInstance(array $config = []): Validator
    {
        return new IpValidator($config);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->destroyApplication();
    }

    public function testInitException(): void
    {
        $this->expectException('yii\base\InvalidConfigException');
        $this->expectExceptionMessage('Both IPv4 and IPv6 checks can not be disabled at the same time');
        new IpValidator(['ipv4' => false, 'ipv6' => false]);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\IpValidatorProvider::rangesForSubstitution
     * @param array $range
     */
    public function testRangesSubstitution($range, array $expectedRange): void
    {
        $validator = new IpValidator(['ranges' => $range]);
        $this->assertEquals($expectedRange, $validator->ranges);
    }

    public function testValidateOrder(): void
    {
        $validator = new IpValidator([
            'ranges' => ['10.0.0.1', '!10.0.0.0/8', '!babe::/8', 'any'],
        ]);

        $this->assertTrue($validator->validate('10.0.0.1'));
        $this->assertFalse($validator->validate('10.0.0.2'));
        $this->assertTrue($validator->validate('192.168.5.101'));
        $this->assertTrue($validator->validate('cafe::babe'));
        $this->assertFalse($validator->validate('babe::cafe'));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\IpValidatorProvider::badIps
     * @param mixed $badIp
     */
    public function testValidateValueNotAnIP($badIp): void
    {
        $validator = new IpValidator();

        $this->assertFalse($validator->validate($badIp));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\IpValidatorProvider::badIps
     * @param mixed $badIp
     */
    public function testValidateModelAttributeNotAnIP($badIp): void
    {
        $validator = new IpValidator();
        $model = new FakedValidationModel();

        $model->attr_ip = $badIp;
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertEquals('attr_ip must be a valid IP address.', $model->getFirstError('attr_ip'));
        $model->clearErrors();


        $validator->ipv4 = false;

        $model->attr_ip = $badIp;
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertEquals('attr_ip must be a valid IP address.', $model->getFirstError('attr_ip'));
        $model->clearErrors();


        $validator->ipv4 = true;
        $validator->ipv6 = false;

        $model->attr_ip = $badIp;
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertEquals('attr_ip must be a valid IP address.', $model->getFirstError('attr_ip'));
        $model->clearErrors();
    }

    public function testValidateValueIPv4(): void
    {
        $validator = new IpValidator();

        $this->assertTrue($validator->validate('192.168.10.11'));
        $this->assertTrue($validator->validate('192.168.005.001'));
        $this->assertFalse($validator->validate('192.168.5.321'));
        $this->assertFalse($validator->validate('!192.168.5.32'));
        $this->assertFalse($validator->validate('192.168.5.32/11'));

        $validator->ipv4 = false;
        $this->assertFalse($validator->validate('192.168.10.11'));

        $validator->ipv4 = true;
        $validator->subnet = null;

        $this->assertTrue($validator->validate('192.168.5.32/11'));
        $this->assertTrue($validator->validate('192.168.5.32/32'));
        $this->assertTrue($validator->validate('0.0.0.0/0'));
        $this->assertFalse($validator->validate('192.168.5.32/33'));
        $this->assertFalse($validator->validate('192.168.5.32/33'));
        $this->assertFalse($validator->validate('192.168.5.32/af'));
        $this->assertFalse($validator->validate('192.168.5.32/11/12'));

        $validator->subnet = true;
        $this->assertTrue($validator->validate('10.0.0.1/24'));
        $this->assertTrue($validator->validate('10.0.0.1/0'));
        $this->assertFalse($validator->validate('10.0.0.1'));

        $validator->negation = true;
        $this->assertTrue($validator->validate('!192.168.5.32/32'));
        $this->assertFalse($validator->validate('!!192.168.5.32/32'));
    }

    public function testValidateValueIPv6(): void
    {
        $validator = new IpValidator();

        $this->assertTrue($validator->validate('2008:fa::1'));
        $this->assertTrue($validator->validate('2008:00fa::0001'));
        $this->assertFalse($validator->validate('2008:fz::0'));
        $this->assertFalse($validator->validate('2008:fa::0::1'));
        $this->assertFalse($validator->validate('!2008:fa::0::1'));
        $this->assertFalse($validator->validate('2008:fa::0:1/64'));

        // IPv6 addresses with an embedded IPv4 address, RFC 4291 section 2.2
        $this->assertTrue($validator->validate('0:0:0:0:0:0:13.1.68.3'));
        $this->assertTrue($validator->validate('0:0:0:0:0:FFFF:129.144.52.38'));
        $this->assertTrue($validator->validate('::13.1.68.3'));
        $this->assertTrue($validator->validate('::FFFF:129.144.52.38'));
        $this->assertTrue($validator->validate('::ffff:0:192.0.2.1'));
        $this->assertTrue($validator->validate('64:ff9b::192.0.2.33'));
        $this->assertTrue($validator->validate('fe80::5efe:192.0.2.1'));
        $this->assertTrue($validator->validate('2001:db8::200:5efe:192.0.2.1'));
        $this->assertTrue($validator->validate('1:2:3:4:5::192.0.2.1'));
        $this->assertTrue($validator->validate('1::2:3:4:5:192.0.2.1'));
        $this->assertFalse($validator->validate('1:2:3:4:5:6:7:192.0.2.1'));
        $this->assertFalse($validator->validate('1:2:3:4:5:6::192.0.2.1'));
        $this->assertFalse($validator->validate('1::2:3:4:5:6:192.0.2.1'));
        $this->assertFalse($validator->validate('1:2:3:4:5:192.0.2.1'));
        $this->assertFalse($validator->validate('::192.0.2.256'));
        $this->assertFalse($validator->validate('0:0:0:0:0:ffff:192.0.2.01'));
        $this->assertFalse($validator->validate('fe80::5efe:192.0.02.1'));

        $validator->ipv4 = false;
        $this->assertTrue($validator->validate('2008:fa::1'));

        $validator->ipv6 = false;
        $this->assertFalse($validator->validate('2008:fa::1'));

        $validator->ipv6 = true;
        $validator->subnet = null;

        $this->assertTrue($validator->validate('2008:fa::0:1/64'));
        $this->assertTrue($validator->validate('2008:fa::0:1/128'));
        $this->assertTrue($validator->validate('2008:fa::0:1/0'));
        $this->assertFalse($validator->validate('!2008:fa::0:1/0'));
        $this->assertFalse($validator->validate('2008:fz::0/129'));

        $validator->subnet = true;
        $this->assertTrue($validator->validate('2008:db0::1/64'));
        $this->assertFalse($validator->validate('2008:db0::1'));

        $validator->negation = true;
        $this->assertTrue($validator->validate('!2008:fa::0:1/64'));
        $this->assertFalse($validator->validate('!!2008:fa::0:1/64'));
    }

    public function testValidateValueIPvBoth(): void
    {
        $validator = new IpValidator();

        $this->assertTrue($validator->validate('192.168.10.11'));
        $this->assertTrue($validator->validate('2008:fa::1'));
        $this->assertTrue($validator->validate('2008:00fa::0001'));
        $this->assertTrue($validator->validate('192.168.005.001'));
        $this->assertFalse($validator->validate('192.168.5.321'));
        $this->assertFalse($validator->validate('!192.168.5.32'));
        $this->assertFalse($validator->validate('192.168.5.32/11'));
        $this->assertFalse($validator->validate('2008:fz::0'));
        $this->assertFalse($validator->validate('2008:fa::0::1'));
        $this->assertFalse($validator->validate('!2008:fa::0::1'));
        $this->assertFalse($validator->validate('2008:fa::0:1/64'));

        $validator->ipv4 = false;
        $this->assertFalse($validator->validate('192.168.10.11'));
        $this->assertTrue($validator->validate('2008:fa::1'));

        $validator->ipv6 = false;
        $validator->ipv4 = true;
        $this->assertTrue($validator->validate('192.168.10.11'));
        $this->assertFalse($validator->validate('2008:fa::1'));

        $validator->ipv6 = true;
        $validator->subnet = null;

        $this->assertTrue($validator->validate('192.168.5.32/11'));
        $this->assertTrue($validator->validate('192.168.5.32/32'));
        $this->assertTrue($validator->validate('0.0.0.0/0'));
        $this->assertTrue($validator->validate('2008:fa::0:1/64'));
        $this->assertTrue($validator->validate('2008:fa::0:1/128'));
        $this->assertTrue($validator->validate('2008:fa::0:1/0'));
        $this->assertFalse($validator->validate('!2008:fa::0:1/0'));
        $this->assertFalse($validator->validate('192.168.5.32/33'));
        $this->assertFalse($validator->validate('2008:fz::0/129'));
        $this->assertFalse($validator->validate('192.168.5.32/33'));
        $this->assertFalse($validator->validate('192.168.5.32/af'));
        $this->assertFalse($validator->validate('192.168.5.32/11/12'));

        $validator->subnet = true;
        $this->assertTrue($validator->validate('10.0.0.1/24'));
        $this->assertTrue($validator->validate('10.0.0.1/0'));
        $this->assertTrue($validator->validate('2008:db0::1/64'));
        $this->assertFalse($validator->validate('2008:db0::1'));
        $this->assertFalse($validator->validate('10.0.0.1'));

        $validator->negation = true;

        $this->assertTrue($validator->validate('!192.168.5.32/32'));
        $this->assertTrue($validator->validate('!2008:fa::0:1/64'));
        $this->assertFalse($validator->validate('!!192.168.5.32/32'));
        $this->assertFalse($validator->validate('!!2008:fa::0:1/64'));
    }

    public function testValidateRangeIPv4(): void
    {
        $validator = new IpValidator([
            'ranges' => ['10.0.1.0/24'],
        ]);
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertFalse($validator->validate('192.5.1.1'));

        $validator->ranges = ['10.0.1.0/24'];
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertFalse($validator->validate('10.0.3.2'));

        $validator->ranges = ['!10.0.1.0/24', '10.0.0.0/8', 'localhost'];
        $this->assertFalse($validator->validate('10.0.1.2'));
        $this->assertTrue($validator->validate('127.0.0.1'));

        $validator->subnet = null;
        $validator->ranges = ['10.0.1.0/24', '!10.0.0.0/8', 'localhost'];
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertTrue($validator->validate('127.0.0.1'));
        $this->assertTrue($validator->validate('10.0.1.28/28'));
        $this->assertFalse($validator->validate('10.2.2.2'));
        $this->assertFalse($validator->validate('10.0.1.1/22'));
    }

    public function testValidateRangeIPv6(): void
    {
        $validator = new IpValidator([
            'ranges' => '2001:db0:1:1::/64',
        ]);
        $this->assertTrue($validator->validate('2001:db0:1:1::6'));
        $this->assertFalse($validator->validate('2001:db0:1:2::7'));

        $validator->ranges = ['2001:db0:1:2::/64'];
        $this->assertTrue($validator->validate('2001:db0:1:2::7'));

        $validator->ranges = ['!2001:db0::/32', '2001:db0:1:2::/64'];
        $this->assertFalse($validator->validate('2001:db0:1:2::7'));

        $validator->subnet = null;
        $validator->ranges = array_reverse($validator->ranges);
        $this->assertTrue($validator->validate('2001:db0:1:2::7'));
    }

    public function testValidateRangeIPvBoth(): void
    {
        $validator = new IpValidator([
            'ranges' => '10.0.1.0/24',
        ]);
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertFalse($validator->validate('192.5.1.1'));
        $this->assertFalse($validator->validate('2001:db0:1:2::7'));

        $validator->ranges = ['10.0.1.0/24', '2001:db0:1:2::/64', '127.0.0.1'];
        $this->assertTrue($validator->validate('2001:db0:1:2::7'));
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertFalse($validator->validate('10.0.3.2'));

        $validator->ranges = ['!system', 'any'];
        $this->assertFalse($validator->validate('127.0.0.1'));
        $this->assertFalse($validator->validate('fe80::face'));
        $this->assertTrue($validator->validate('8.8.8.8'));

        $validator->subnet = null;
        $validator->ranges = ['10.0.1.0/24', '2001:db0:1:2::/64', 'localhost', '!any'];
        $this->assertTrue($validator->validate('10.0.1.2'));
        $this->assertTrue($validator->validate('2001:db0:1:2::7'));
        $this->assertTrue($validator->validate('127.0.0.1'));
        $this->assertTrue($validator->validate('10.0.1.28/28'));
        $this->assertFalse($validator->validate('10.2.2.2'));
        $this->assertFalse($validator->validate('10.0.1.1/22'));
    }

    public function testValidateAttributeIPv4(): void
    {
        $validator = new IpValidator();
        $model = new FakedValidationModel();

        $validator->subnet = null;

        $model->attr_ip = '8.8.8.8';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('8.8.8.8', $model->attr_ip);

        $validator->subnet = false;

        $model->attr_ip = '8.8.8.8';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('8.8.8.8', $model->attr_ip);

        $model->attr_ip = '8.8.8.8/24';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertTrue($model->hasErrors('attr_ip'));
        $this->assertEquals('attr_ip must not be a subnet.', $model->getFirstError('attr_ip'));
        $model->clearErrors();

        $validator->subnet = null;
        $validator->normalize = true;

        $model->attr_ip = '8.8.8.8';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('8.8.8.8/32', $model->attr_ip);
    }

    public function testValidateAttributeIPv6(): void
    {
        $validator = new IpValidator();
        $model = new FakedValidationModel();

        $validator->subnet = null;

        $model->attr_ip = '2001:db0:1:2::1';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('2001:db0:1:2::1', $model->attr_ip);

        $validator->subnet = false;

        $model->attr_ip = '2001:db0:1:2::7';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('2001:db0:1:2::7', $model->attr_ip);

        $model->attr_ip = '2001:db0:1:2::7/64';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertTrue($model->hasErrors('attr_ip'));
        $this->assertEquals('attr_ip must not be a subnet.', $model->getFirstError('attr_ip'));
        $model->clearErrors();

        $validator->subnet = null;
        $validator->normalize = true;

        $model->attr_ip = 'fa01::1';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('fa01::1/128', $model->attr_ip);

        $model->attr_ip = 'fa01::1/64';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('fa01::1/64', $model->attr_ip);

        $validator->expandIPv6 = true;

        $model->attr_ip = 'fa01::1/64';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertFalse($model->hasErrors('attr_ip'));
        $this->assertEquals('fa01:0000:0000:0000:0000:0000:0000:0001/64', $model->attr_ip);

        $model->attr_ip = 'fa01::2/614';
        $validator->validateAttribute($model, 'attr_ip');
        $this->assertTrue($model->hasErrors('attr_ip'));
        $this->assertEquals('fa01::2/614', $model->attr_ip);
        $this->assertEquals('attr_ip contains wrong subnet mask.', $model->getFirstError('attr_ip'));
    }

    public function testValidateAttributeAddsIpv4NotAllowedError(): void
    {
        $validator = new IpValidator(['ipv4' => false]);

        $model = new FakedValidationModel();

        $model->attr_ip = '127.0.0.1';

        $validator->validateAttribute($model, 'attr_ip');

        $this->assertTrue(
            $model->hasErrors('attr_ip'),
            'A disabled IP version must be rejected.',
        );
        $this->assertSame(
            'attr_ip must not be an IPv4 address.',
            $model->getFirstError('attr_ip'),
            'Error must come from the IPv4 template.',
        );
    }

    public function testValidateAttributeAddsIpv6NotAllowedError(): void
    {
        $validator = new IpValidator(['ipv6' => false]);

        $model = new FakedValidationModel();

        $model->attr_ip = '::1';

        $validator->validateAttribute($model, 'attr_ip');

        $this->assertTrue(
            $model->hasErrors('attr_ip'),
            'A disabled IP version must be rejected.',
        );
        $this->assertSame(
            'attr_ip must not be an IPv6 address.',
            $model->getFirstError('attr_ip'),
            'Error must come from the IPv6 template.',
        );
    }

    public function testSetRangesResolvesDoubleNegation(): void
    {
        $validator = new IpValidator();

        $validator->networks['test'] = ['!10.0.0.1', '192.168.0.1'];

        $validator->setRanges(['!test']);

        $this->assertSame(
            ['10.0.0.1', '!192.168.0.1'],
            $validator->getRanges(),
            'Two negations must cancel each other out.',
        );
    }

    /**
     * Legacy client-side contract; not applicable to 22.0.
     */
    public function testClientValidateAttribute(): void
    {
        $validator = new IpValidator(['skipOnEmpty' => true]);
        $model = new FakedValidationModel();

        $model->attr_ip = '192.168.10.11';

        $expected = 'yii.validation.ip(value, messages, {"ipv4Pattern":/^(?:(?:2(?:[0-4]\\d|5[0-5])|[0-1]?\\d?\\d)\\.){3}(?:(?:2([0-4]\\d|5[0-5])|[0-1]?\\d?\\d))$/'
            . ',"ipv6Pattern":/^(([\\da-fA-F]{1,4}:){7}[\\da-fA-F]{1,4}|([\\da-fA-F]{1,4}:){1,7}:|([\\da-fA-F]{1,4}:){1,6}:[\\da-fA-F]{1,4}|([\\da-fA-F]{1,4}:){1,5}(:[\\da-fA-F]{1,4}){1,2}|([\\da-fA-F]{1,4}:){1,4}(:[\\da-fA-F]{1,4}){1,3}|([\\da-fA-F]{1,4}:){1,3}(:[\\da-fA-F]{1,4}){1,4}|([\\da-fA-F]{1,4}:){1,2}(:[\\da-fA-F]{1,4}){1,5}|[\\da-fA-F]{1,4}:((:[\\da-fA-F]{1,4}){1,6})|:((:[\\da-fA-F]{1,4}){1,7}|:)|fe80:(:[\\da-fA-F]{0,4}){0,4}%[\\da-zA-Z]+|::(ffff(:0{1,4})?:)?((25[0-5]|(2[0-4]|1?\\d)?\\d)\\.){3}(25[0-5]|(2[0-4]|1?\\d)?\\d)|([\\da-fA-F]{1,4}:){1,4}:((25[0-5]|(2[0-4]|1?[\\d])?\\d)\\.){3}(25[0-5]|(2[0-4]|1?\\d)?\\d)|(([\\da-fA-F]{1,4}:){6}|([\\da-fA-F]{1,4}:){1,5}:|([\\da-fA-F]{1,4}:){1,4}:[\\da-fA-F]{1,4}:|([\\da-fA-F]{1,4}:){1,3}(:[\\da-fA-F]{1,4}){1,2}:|([\\da-fA-F]{1,4}:){1,2}(:[\\da-fA-F]{1,4}){1,3}:|[\\da-fA-F]{1,4}:(:[\\da-fA-F]{1,4}){1,4}:|::([\\da-fA-F]{1,4}:){0,5})((25[0-5]|2[0-4]\\d|1\\d\\d|[1-9]?\\d)\\.){3}(25[0-5]|2[0-4]\\d|1\\d\\d|[1-9]?\\d))$/'
            . ',"messages":{"ipv6NotAllowed":"attr_ip must not be an IPv6 address.","ipv4NotAllowed":"attr_ip must not be an IPv4 address.","message":"attr_ip must be a valid IP address.","noSubnet":"attr_ip must be an IP address with specified subnet.","hasSubnet":"attr_ip must not be a subnet."}'
            . ',"ipv4":true,"ipv6":true,"ipParsePattern":/^(\\!?)(.+?)(\\/(\\d+))?$/,"negation":false,"subnet":false,"skipOnEmpty":1});';

        $this->assertSame(
            $expected,
            $validator->clientValidateAttribute($model, 'attr_ip', new ViewStub()),
            'Client script must pin the whole option set.',
        );
    }

    public function testValidateValueRejectsTrailingNewline(): void
    {
        $validator = new IpValidator();
        $subnetValidator = new IpValidator(['subnet' => null]);

        $this->assertFalse($validator->validate("192.168.10.11\n"));
        $this->assertFalse($validator->validate("2008:fa::1\n"));
        $this->assertFalse($subnetValidator->validate("192.168.10.0/24\n"));
    }

    /**
     * @dataProvider provideNotConvertibleIPs
     */
    public function testValidateRangeRejectsNotConvertibleIP(string $ip): void
    {
        $validator = new IpValidator(['ranges' => ['!private', '!linklocal', '!2001:db8::/32', 'any']]);
        $error = null;

        $this->assertFalse($validator->validate($ip, $error));
        $this->assertSame('the input value must be a valid IP address.', $error);
    }

    public static function provideNotConvertibleIPs(): array
    {
        return [
            ['010.0.0.1'],
            ['192.168.005.001'],
            ['2001:db8::192.0.2.01'],
            ['fe80::1%eth0'],
        ];
    }

    public function testValidateAttributeDoesNotExpandNotConvertibleIPv6(): void
    {
        $validator = new IpValidator(['expandIPv6' => true]);
        $model = new FakedValidationModel();

        $model->attr_ip = '::ffff:192.0.2.01';
        $validator->validateAttribute($model, 'attr_ip');

        $this->assertSame('attr_ip must be a valid IP address.', $model->getFirstError('attr_ip'));
        $this->assertSame('::ffff:192.0.2.01', $model->attr_ip);
    }
}
