<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

declare(strict_types=1);

namespace yiiunit\framework\validators;

use IntlDateFormatter;
use yii\base\InvalidConfigException;
use yii\validators\DateValidator;
use yiiunit\data\validators\models\FakedValidationModel;
use yiiunit\framework\i18n\IntlTestHelper;
use yiiunit\TestCase;

/**
 * @group validators
 */
class DateValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        IntlTestHelper::setIntlStatus($this);

        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'ru-RU',
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        IntlTestHelper::resetIntlStatus();
    }

    public function testEnsureMessageIsSet(): void
    {
        $val = new DateValidator();
        $this->assertTrue($val->message !== null && strlen($val->message) > 1);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidateValue(string $timezone): void
    {
        date_default_timezone_set($timezone);
        $this->testValidateValue($timezone);

        $this->mockApplication([
            'language' => 'en-GB',
            'components' => [
                'formatter' => [
                    'dateFormat' => 'short',
                ],
            ],
        ]);
        $val = new DateValidator();
        $this->assertTrue($val->validate('31/5/2017'));
        $this->assertFalse($val->validate('5/31/2017'));
        $val = new DateValidator(['format' => 'short', 'locale' => 'en-GB']);
        $this->assertTrue($val->validate('31/5/2017'));
        $this->assertFalse($val->validate('5/31/2017'));

        $this->mockApplication([
            'language' => 'de-DE',
            'components' => [
                'formatter' => [
                    'dateFormat' => 'short',
                ],
            ],
        ]);
        $val = new DateValidator();
        $this->assertTrue($val->validate('31.5.2017'));
        $this->assertFalse($val->validate('5.31.2017'));
        $val = new DateValidator(['format' => 'short', 'locale' => 'de-DE']);
        $this->assertTrue($val->validate('31.5.2017'));
        $this->assertFalse($val->validate('5.31.2017'));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidateValue(string $timezone): void
    {
        date_default_timezone_set($timezone);

        // test PHP format
        $val = new DateValidator(['format' => 'php:Y-m-d']);
        $this->assertFalse($val->validate('3232-32-32'));
        $this->assertTrue($val->validate('2013-09-13'));
        $this->assertFalse($val->validate('31.7.2013'));
        $this->assertFalse($val->validate('31-7-2013'));
        $this->assertFalse($val->validate('20121212'));
        $this->assertFalse($val->validate('asdasdfasfd'));
        $this->assertFalse($val->validate('2012-12-12foo'));
        $this->assertFalse($val->validate(''));
        $this->assertFalse($val->validate(time()));
        $val->format = 'php:U';
        $this->assertTrue($val->validate(time()));
        $val->format = 'php:d.m.Y';
        $this->assertTrue($val->validate('31.7.2013'));
        $val->format = 'php:Y-m-!d H:i:s';
        $this->assertTrue($val->validate('2009-02-15 15:16:17'));

        // test ICU format
        $val = new DateValidator(['format' => 'yyyy-MM-dd']);
        $this->assertFalse($val->validate('3232-32-32'));
        $this->assertTrue($val->validate('2013-09-13'));
        $this->assertFalse($val->validate('31.7.2013'));
        $this->assertFalse($val->validate('31-7-2013'));
        $this->assertFalse($val->validate('20121212'));
        $this->assertFalse($val->validate('asdasdfasfd'));
        $this->assertFalse($val->validate('2012-12-12foo'));
        $this->assertFalse($val->validate(''));
        $this->assertFalse($val->validate(time()));
        $val->format = 'dd.MM.yyyy';
        $this->assertTrue($val->validate('31.7.2013'));
        $val->format = 'yyyy-MM-dd HH:mm:ss';
        $this->assertTrue($val->validate('2009-02-15 15:16:17'));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidateAttributePHPFormat(string $timezone): void
    {
        $this->testValidateAttributePHPFormat($timezone);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidateAttributePHPFormat(string $timezone): void
    {
        date_default_timezone_set($timezone);

        // error-array-add
        $val = new DateValidator(['format' => 'php:Y-m-d']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13';
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $model = new FakedValidationModel();
        $model->attr_date = '1375293913';
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
        //// timestamp attribute
        $val = new DateValidator(['format' => 'php:Y-m-d', 'timestampAttribute' => 'attr_timestamp']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertEquals(
            1_379_030_400, // 2013-09-13 00:00:00
            $model->attr_timestamp
        );
        // array value
        $val = new DateValidator(['format' => 'php:Y-m-d']);
        $model = FakedValidationModel::createWithAttributes(['attr_date' => ['2013-09-13']]);
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidateAttributeICUFormat(string $timezone): void
    {
        $this->testValidateAttributeICUFormat($timezone);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidateAttributeICUFormat(string $timezone): void
    {
        date_default_timezone_set($timezone);

        // error-array-add
        $val = new DateValidator(['format' => 'yyyy-MM-dd']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13';
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $model = new FakedValidationModel();
        $model->attr_date = '1375293913';
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
        //// timestamp attribute
        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'timestampAttribute' => 'attr_timestamp']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(
            1_379_030_400, // 2013-09-13 00:00:00
            $model->attr_timestamp
        );
        // array value
        $val = new DateValidator(['format' => 'yyyy-MM-dd']);
        $model = FakedValidationModel::createWithAttributes(['attr_date' => ['2013-09-13']]);
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
        // invalid format
        $val = new DateValidator(['format' => 'yyyy-MM-dd']);
        $model = FakedValidationModel::createWithAttributes(['attr_date' => '2012-12-12foo']);
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
    }

    public function testIntlMultibyteString(): void
    {
        $val = new DateValidator(['format' => 'dd MMM yyyy', 'locale' => 'de_DE']);
        $model = FakedValidationModel::createWithAttributes(['attr_date' => '12 Mai 2014']);
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));

        $val = new DateValidator(['format' => 'dd MMM yyyy', 'locale' => 'ru_RU']);
        $model = FakedValidationModel::createWithAttributes(['attr_date' => '12 мая 2014']);
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
    }

    public function testIntlDayPeriodsPreservePhpHoursAndDateDefaults(): void
    {
        foreach (['上午' => '01:15', '下午' => '13:15'] as $period => $time) {
            foreach (['h:i a' => '', 'Y-m-d H:i A' => '2025-03-11 '] as $format => $date) {
                $validator = new DateValidator([
                    'format' => 'php:' . $format,
                    'locale' => 'zh-CN',
                    'timestampAttribute' => 'attr_timestamp',
                ]);
                $model = new FakedValidationModel();
                $model->attr_date = $date . '01:15 ' . $period;
                $validator->validateAttribute($model, 'attr_date');
                $this->assertSame(strtotime($date . $time), $model->attr_timestamp, $model->attr_date);
            }
        }
    }

    public function testIntlDayPeriodsAndCompositePhpFormats(): void
    {
        $formatter = new \yii\i18n\Formatter(['locale' => 'zh-CN', 'timeZone' => 'UTC']);
        foreach (['php:Y-m-d h:i a', 'php:Y-m-d h:i A', 'php:r', 'php:c'] as $format) {
            $validator = new DateValidator(['format' => $format, 'locale' => 'zh-CN']);
            $this->assertTrue($validator->validate($formatter->asDatetime(1741698900, $format)), $format);
        }
    }

    public function testIntlFallbackPreservesRequiredPhpDateFields(): void
    {
        $validator = new DateValidator(['format' => 'php:Y-m-d H:i:s.u', 'strictDateFormat' => true]);
        $this->assertFalse($validator->validate('2025-03-11 12:15:22.'));

        $validator->format = 'php:d M Y H:i:s.u';
        $this->assertFalse($validator->validate('11 Mar 2025 12:15:22.'));

        $validator->format = 'php:Y-m-dS';
        $this->assertFalse($validator->validate('2025-03-11'));
    }

    /**
     * Values produced by Formatter for `php:` formats use intl and may contain localized
     * month names that the PHP parser can't read, so intl is used as a fallback.
     * @see https://github.com/yiisoft/yii2/issues/17085
     */
    public function testIntlPhpFormatWithLocalizedMonth(): void
    {
        $val = new DateValidator(['format' => 'php:d M Y', 'locale' => 'de-DE']);
        $this->assertTrue($val->validate('01 Feb. 2019'));

        $val = new DateValidator(['format' => 'php:d M Y', 'locale' => 'fr-FR']);
        $this->assertTrue($val->validate('01 févr. 2019'));

        // the fallback enforces an exact round-trip, so normalized or invalid input is still rejected
        $val = new DateValidator(['format' => 'php:d M Y', 'locale' => 'de-DE']);
        $this->assertFalse($val->validate('01 Februar 2019'));
        $this->assertFalse($val->validate('32 Feb. 2019'));

        // the PHP parser remains the primary path and still rejects invalid values
        $val = new DateValidator(['format' => 'php:d M Y']);
        $this->assertTrue($val->validate('02 Feb 2019'));
        $this->assertFalse($val->validate('32 Feb 2019'));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timestampFormats
     * @param string|null $format
     * @param string $date
     * @param string|int $expectedDate
     * @param string $timezone
     * @param string $appTimezone
     */
    public function testIntlTimestampAttributeFormat($format, $date, $expectedDate, $timezone, $appTimezone): void
    {
        $this->testTimestampAttributeFormat($format, $date, $expectedDate, $timezone, $appTimezone);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timestampFormats
     * @param string|null $format
     * @param string $date
     * @param string|int $expectedDate
     * @param string $timezone
     * @param string $appTimezone
     */
    public function testTimestampAttributeFormat($format, $date, $expectedDate, $timezone, $appTimezone): void
    {
        date_default_timezone_set($timezone);

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => $format, 'timeZone' => $appTimezone]);
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame($expectedDate, $model->attr_timestamp);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidationWithTime(string $timezone): void
    {
        // prepare data for specific ICU version, see https://github.com/yiisoft/yii2/issues/15140
        switch (true) {
            case (version_compare(INTL_ICU_VERSION, '55.1', '>=')):
                $enGB_dateTime_valid = '31/05/2017, 12:30';
                $enGB_dateTime_invalid = '05/31/2017, 12:30';
                $deDE_dateTime_valid = '31.05.2017, 12:30';
                $deDE_dateTime_invalid = '05.31.2017, 12:30';
                break;
            default:
                $enGB_dateTime_valid = '31/5/2017 12:30';
                $enGB_dateTime_invalid = '5/31/2017 12:30';
                $deDE_dateTime_valid = '31.5.2017 12:30';
                $deDE_dateTime_invalid = '5.31.2017 12:30';
        }

        $this->testValidationWithTime($timezone);

        $this->mockApplication([
            'language' => 'en-GB',
            'components' => [
                'formatter' => [
                    'dateFormat' => 'long',
                    'datetimeFormat' => 'short', // this is the format to be used by the validator by default
                ],
            ],
        ]);

        $val = new DateValidator(['type' => DateValidator::TYPE_DATETIME]);
        $this->assertTrue($val->validate($enGB_dateTime_valid));
        $this->assertFalse($val->validate($enGB_dateTime_invalid));
        $val = new DateValidator(['format' => 'short', 'locale' => 'en-GB', 'type' => DateValidator::TYPE_DATETIME]);
        $this->assertTrue($val->validate($enGB_dateTime_valid));
        $this->assertFalse($val->validate($enGB_dateTime_invalid));
        $this->mockApplication([
            'language' => 'de-DE',
            'components' => [
                'formatter' => [
                    'dateFormat' => 'long',
                    'datetimeFormat' => 'short', // this is the format to be used by the validator by default
                ],
            ],
        ]);
        $val = new DateValidator(['type' => DateValidator::TYPE_DATETIME]);
        $this->assertTrue($val->validate($deDE_dateTime_valid));
        $this->assertFalse($val->validate($deDE_dateTime_invalid));
        $val = new DateValidator(['format' => 'short', 'locale' => 'de-DE', 'type' => DateValidator::TYPE_DATETIME]);
        $this->assertTrue($val->validate($deDE_dateTime_valid));
        $this->assertFalse($val->validate($deDE_dateTime_invalid));
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidationWithTime(string $timezone): void
    {
        date_default_timezone_set($timezone);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timeZone' => 'UTC'
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 14:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(1_379_082_195, $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(1_379_082_195, $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 14:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 14:23:15', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 14:23:15', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'php:Y-m-d H:i:s',
            'timeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 14:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 14:23:15', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'php:Y-m-d H:i:s',
            'timeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 14:23:15', $model->attr_timestamp);

        // setting non-UTC defaultTimeZone should not impact values with format where time part is provided
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd HH:mm:ss',
            'timestampAttribute' => 'attr_timestamp',
            'timeZone' => 'UTC',
            'defaultTimeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(1_379_089_395, $model->attr_timestamp); // = 2013-09-13 16:23:15 UTC
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidationWithTimeAndOutputTimeZone(string $timezone): void
    {
        $this->testValidationWithTime($timezone);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidationWithTimeAndOutputTimeZone(string $timezone): void
    {
        date_default_timezone_set($timezone);

        $val = new DateValidator(['format' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'Europe/Berlin', 'timeZone' => 'UTC']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 14:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 16:23:15', $model->attr_timestamp);
        $val = new DateValidator(['format' => 'php:Y-m-d H:i:s', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'Europe/Berlin', 'timeZone' => 'UTC']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 14:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 16:23:15', $model->attr_timestamp);

        $val = new DateValidator(['format' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'Europe/Berlin', 'timeZone' => 'Europe/Berlin']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 16:23:15', $model->attr_timestamp);
        $val = new DateValidator(['format' => 'php:Y-m-d H:i:s', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'Europe/Berlin', 'timeZone' => 'Europe/Berlin']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 16:23:15', $model->attr_timestamp);

        $val = new DateValidator(['format' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'America/New_York', 'timeZone' => 'Europe/Berlin']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 10:23:15', $model->attr_timestamp);
        $val = new DateValidator(['format' => 'php:Y-m-d H:i:s', 'timestampAttribute' => 'attr_timestamp', 'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss', 'timestampAttributeTimeZone' => 'America/New_York', 'timeZone' => 'Europe/Berlin']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13 16:23:15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2013-09-13 10:23:15', $model->attr_timestamp);
    }

    /**
     * The following cases (when no time is specified for 'format') usually raise questions.
     * See the discussion here: https://github.com/yiisoft/yii2/issues/14795
     *
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testValidationWithoutTime(string $timezone): void
    {
        date_default_timezone_set($timezone);

        // timeZone => UTC, timestampAttributeTimeZone => <default>
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        // timeZone => Europe/Berlin, timestampAttributeTimeZone => <default>
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        // timeZone => UTC, timestampAttributeTimeZone => Europe/Berlin
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 02:00:00', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 02:00:00', $model->attr_timestamp);

        // timeZone => Europe/Berlin, timestampAttributeTimeZone => Europe/Berlin
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'Europe/Berlin',
            'timestampAttributeTimeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 02:00:00', $model->attr_timestamp);

        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'Europe/Berlin',
            'timestampAttributeTimeZone' => 'Europe/Berlin',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 02:00:00', $model->attr_timestamp);

        // defaultTimeZone different than UTC:

        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timeZone' => 'Europe/Warsaw',
            'defaultTimeZone' => 'Europe/Warsaw',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(1_497_477_600, $model->attr_timestamp); // = 2017-06-14 22:00:00 UTC = 2017-06-15 00:00:00 Europe/Warsaw

        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'defaultTimeZone' => 'Europe/Warsaw',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame(1_497_477_600, $model->attr_timestamp);

        // ICU, timeZone => America/Jamaica, timestampAttributeTimeZone => UTC (default)
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        // PHP, timeZone => America/Jamaica, timestampAttributeTimeZone => UTC (default)
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-15 00:00:00', $model->attr_timestamp);

        // ICU, timeZone => UTC (default), timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-14 19:00:00', $model->attr_timestamp);

        // PHP, timeZone => UTC (default), timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-14 19:00:00', $model->attr_timestamp);

        // ICU, timeZone => America/Jamaica, timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-14 19:00:00', $model->attr_timestamp);

        // PHP, timeZone => America/Jamaica, timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'timeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2017-06-15';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2017-06-14 19:00:00', $model->attr_timestamp);

        // ICU, defaultTimeZone => America/Jamaica, timestampAttributeTimeZone => UTC (default)
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-27 05:00:00', $model->attr_timestamp);

        // PHP, defaultTimeZone => America/Jamaica, timestampAttributeTimeZone => UTC (default)
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'UTC',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-27 05:00:00', $model->attr_timestamp);

        // ICU, defaultTimeZone => UTC (default), timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-26 19:00:00', $model->attr_timestamp);

        // PHP, defaultTimeZone => UTC (default), timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'UTC',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-26 19:00:00', $model->attr_timestamp);

        // ICU, defaultTimeZone => America/Jamaica, timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'yyyy-MM-dd',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-27 00:00:00', $model->attr_timestamp);

        // PHP, defaultTimeZone => America/Jamaica, timestampAttributeTimeZone => America/Jamaica
        $val = new DateValidator([
            'format' => 'php:Y-m-d',
            'timestampAttribute' => 'attr_timestamp',
            'timestampAttributeFormat' => 'yyyy-MM-dd HH:mm:ss',
            'defaultTimeZone' => 'America/Jamaica',
            'timestampAttributeTimeZone' => 'America/Jamaica',
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '2020-01-27';
        $model->attr_timestamp = true;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertFalse($model->hasErrors('attr_timestamp'));
        $this->assertSame('2020-01-27 00:00:00', $model->attr_timestamp);
    }

    /**
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::timezones
     */
    public function testIntlValidationWithoutTime(string $timezone): void
    {
        $this->testValidationWithoutTime($timezone);
    }

    public function testIntlValidateRange(): void
    {
        $this->testValidateValueRange();
    }

    public function testValidateValueRange(): void
    {
        if (PHP_INT_SIZE == 8) { // this passes only on 64bit systems
            // intl parser allows 14 for yyyy pattern, see the following for more details:
            // https://github.com/yiisoft/yii2/blob/a003a8fb487dfa60c0f88ecfacf18a7407ced18b/framework/validators/DateValidator.php#L51-L57
            $date = '14-09-13';
            $val = new DateValidator(['format' => 'yyyy-MM-dd']);
            $this->assertTrue($val->validate($date), "$date is valid");

            $min = '1900-01-01';
            $beforeMin = '1899-12-31';
        } else {
            $min = '1920-01-01';
            $beforeMin = '1919-12-31';
        }

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => $min]);
        $date = '1958-01-12';
        $this->assertTrue($val->validate($date), "$date is valid");

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'max' => '2000-01-01']);
        $date = '2014-09-13';
        $this->assertFalse($val->validate($date), "$date is too big");
        $date = '1958-01-12';
        $this->assertTrue($val->validate($date), "$date is valid");

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => $min, 'max' => '2000-01-01']);
        $this->assertTrue($val->validate('1999-12-31'), 'max -1 day is valid');
        $this->assertTrue($val->validate('2000-01-01'), 'max is inside range');
        $this->assertTrue($val->validate($min), 'min is inside range');
        $this->assertFalse($val->validate($beforeMin), 'min -1 day is invalid');
        $this->assertFalse($val->validate('2000-01-02'), 'max +1 day is invalid');
    }

    private function validateModelAttribute(\yii\validators\DateValidator $validator, string $date, bool $expected, string $message = ''): void
    {
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $validator->validateAttribute($model, 'attr_date');
        if (!$expected) {
            $this->assertTrue($model->hasErrors('attr_date'), $message);
        } else {
            $this->assertFalse($model->hasErrors('attr_date'), $message);
        }
    }

    public function testIntlValidateAttributeRange(): void
    {
        $this->testValidateAttributeRange();
    }

    public function testValidateAttributeRange(): void
    {
        if (PHP_INT_SIZE == 8) { // this passes only on 64bit systems
            // intl parser allows 14 for yyyy pattern, see the following for more details:
            // https://github.com/yiisoft/yii2/blob/a003a8fb487dfa60c0f88ecfacf18a7407ced18b/framework/validators/DateValidator.php#L51-L57
            $val = new DateValidator(['format' => 'yyyy-MM-dd']);
            $date = '14-09-13';
            $this->validateModelAttribute($val, $date, true, "$date is valid");

            $min = '1900-01-01';
            $beforeMin = '1899-12-31';
        } else {
            $min = '1920-01-01';
            $beforeMin = '1919-12-31';
        }

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => $min]);
        $date = '1958-01-12';
        $this->validateModelAttribute($val, $date, true, "$date is valid");

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'max' => '2000-01-01']);
        $date = '2014-09-13';
        $this->validateModelAttribute($val, $date, false, "$date is too big");
        $date = '1958-01-12';
        $this->validateModelAttribute($val, $date, true, "$date is valid");

        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => $min, 'max' => '2000-01-01']);
        $this->validateModelAttribute($val, '1999-12-31', true, 'max -1 day is valid');
        $this->validateModelAttribute($val, '2000-01-01', true, 'max is inside range');
        $this->validateModelAttribute($val, $min, true, 'min is inside range');
        $this->validateModelAttribute($val, $beforeMin, false, 'min -1 day is invalid');
        $this->validateModelAttribute($val, '2000-01-02', false, 'max +1 day is invalid');
    }

    public function testIntlValidateValueRangeOld(): void
    {
        if ($this->checkOldIcuBug()) {
            $this->markTestSkipped('ICU is too old.');
        }
        $date = '14-09-13';
        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => '1920-01-01']);
        $this->assertFalse($val->validate($date), "$date is too small");
    }

    public function testIntlValidateAttributeRangeOld(): void
    {
        if ($this->checkOldIcuBug()) {
            $this->markTestSkipped('ICU is too old.');
        }
        $date = '14-09-13';
        $val = new DateValidator(['format' => 'yyyy-MM-dd', 'min' => '1920-01-01']);
        $this->validateModelAttribute($val, $date, false, "$date is too small");
    }

    /**
     * Returns true if the version of ICU is old and has a bug that makes it
     * impossible to parse two digit years properly.
     * @see https://unicode-org.atlassian.net/browse/ICU-9836
     * @return bool
     */
    private function checkOldIcuBug()
    {
        $date = '14';
        $formatter = new IntlDateFormatter('en-US', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'yyyy');
        $parsePos = 0;
        $parsedDate = @$formatter->parse($date, $parsePos);

        if (is_int($parsedDate) && $parsedDate > 0) {
            return true;
        }

        return false;
    }

    /**
     * @depends testValidateAttributePHPFormat
     */
    public function testTimestampAttributeSkipValidation(): void
    {
        // timestamp as integer
        $val = new DateValidator(['format' => 'php:Y/m/d', 'timestampAttribute' => 'attr_date']);
        $model = new FakedValidationModel();
        $model->attr_date = 1_379_030_400;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));

        $val = new DateValidator(['format' => 'php:Y/m/d', 'timestampAttribute' => 'attr_date']);
        $model = new FakedValidationModel();
        $model->attr_date = 'invalid';
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));

        // timestamp as formatted date
        $val = new DateValidator(['format' => 'php:Y/m/d', 'timestampAttribute' => 'attr_date', 'timestampAttributeFormat' => 'php:Y-m-d']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-13';
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));

        $val = new DateValidator(['format' => 'php:Y/m/d', 'timestampAttribute' => 'attr_date', 'timestampAttributeFormat' => 'php:Y-m-d']);
        $model = new FakedValidationModel();
        $model->attr_date = '2013-09-2013';
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
    }

    /**
     * Test dates that don't pass strict intl validation
     *
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::strictDateFormatIntlFail
     * @param $format
     * @param $date
     * @param $strictDateFormat
     */
    public function testStrictDateFormatIntlFail(string $format, string $date, bool $strictDateFormat): void
    {
        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'en-US',
        ]);
        IntlTestHelper::$enableIntl = true;

        $val = new DateValidator(['format' => $format, 'strictDateFormat' => $strictDateFormat]);
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
    }

    /**
     * Test dates that pass strict intl validation
     *
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::strictDateFormatIntlPass
     * @param $format
     * @param $date
     * @param $strictDateFormat
     */
    public function testStrictDateFormatIntlPass(string $format, string $date, bool $strictDateFormat): void
    {
        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'en-US',
        ]);
        IntlTestHelper::$enableIntl = true;

        $val = new DateValidator(['format' => $format, 'strictDateFormat' => $strictDateFormat]);
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
    }

    /**
     * Test dates that don't pass strict php validation
     *
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::strictDateFormatPhpFail
     * @param $format
     * @param $date
     * @param $strictDateFormat
     */
    public function testStrictDateFormatPhpFail(string $format, string $date, bool $strictDateFormat): void
    {
        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'en-US',
        ]);
        IntlTestHelper::$enableIntl = false;

        $val = new DateValidator(['format' => $format, 'strictDateFormat' => $strictDateFormat]);
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $val->validateAttribute($model, 'attr_date');
        $this->assertTrue($model->hasErrors('attr_date'));
    }

    /**
     * Test dates that pass strict php validation
     *
     * @dataProvider \yiiunit\framework\validators\providers\DateValidatorProvider::strictDateFormatPhpPass
     * @param $format
     * @param $date
     * @param $strictDateFormat
     */
    public function testStrictDateFormatPhpPass(string $format, string $date, bool $strictDateFormat): void
    {
        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'en-US',
        ]);
        IntlTestHelper::$enableIntl = false;

        $val = new DateValidator(['format' => $format, 'strictDateFormat' => $strictDateFormat]);
        $model = new FakedValidationModel();
        $model->attr_date = $date;
        $val->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
    }

    /**
     * @depends testValidateAttributePHPFormat
     */
    public function testTimestampAttributeOnEmpty(): void
    {
        $validator = new DateValidator([
            'format' => 'php:Y/m/d',
            'timestampAttribute' => 'attr_date',
            'skipOnEmpty' => false,
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '';
        $validator->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertNull($model->attr_date);

        $validator = new DateValidator([
            'format' => 'php:Y/m/d',
            'timestampAttribute' => 'attr_timestamp',
            'skipOnEmpty' => false,
        ]);
        $model = new FakedValidationModel();
        $model->attr_date = '';
        $model->attr_timestamp = 1_379_030_400;
        $validator->validateAttribute($model, 'attr_date');
        $this->assertFalse($model->hasErrors('attr_date'));
        $this->assertNull($model->attr_timestamp);
    }

    /**
     * Tests that DateValidator with format `php:U` does not truncate timestamp to date.
     * @see https://github.com/yiisoft/yii2/issues/15628
     */
    public function testIssue15628(): void
    {
        $validator = new DateValidator(['format' => 'php:U', 'type' => DateValidator::TYPE_DATETIME, 'timestampAttribute' => 'attr_date']);
        $model = new FakedValidationModel();
        $value = 1_518_023_610;
        $model->attr_date = $value;

        $validator->validateAttribute($model, 'attr_date');

        $this->assertEquals($value, $model->attr_date);
    }

    public function testInitTakesTimeFormatFromFormatter(): void
    {
        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'ru-RU',
            'components' => [
                'formatter' => [
                    'timeFormat' => 'php:H:i:s',
                ],
            ],
        ]);

        $val = new DateValidator(['type' => DateValidator::TYPE_TIME]);

        $this->assertSame(
            'php:H:i:s',
            $val->format,
            'Format must be taken from the formatter time format.',
        );
        $this->assertTrue(
            $val->validate('15:16:17'),
            'A time matching the configured format must pass.',
        );
        $this->assertFalse(
            $val->validate('not a time'),
            'A string without time parts must be rejected.',
        );
    }

    public function testIntlValidateValueWithTimeType(): void
    {
        $val = new DateValidator(['type' => DateValidator::TYPE_TIME, 'format' => 'short', 'locale' => 'de-DE']);

        $this->assertTrue(
            $val->validate('12:00'),
            'A localized short time must pass.',
        );
        $this->assertFalse(
            $val->validate('not a time'),
            'A string without time parts must be rejected.',
        );
    }

    public function testThrowInvalidConfigExceptionForUnknownType(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('Unknown validation type set for DateValidator::$type: invalid');

        new DateValidator(['type' => 'invalid']);
    }

    public function testThrowInvalidConfigExceptionWhenTypeIsMutatedAfterInitWithIntl(): void
    {
        IntlTestHelper::$enableIntl = true;

        $val = new DateValidator(['format' => 'short']);

        $val->type = 'invalid';

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('Unknown validation type set for DateValidator::$type: invalid');

        $val->validate('12:00');
    }

    public function testThrowInvalidConfigExceptionForInvalidMin(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('Invalid min date value: invalid');

        new DateValidator(['format' => 'php:Y-m-d', 'min' => 'invalid']);
    }

    public function testThrowInvalidConfigExceptionForInvalidMax(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('Invalid max date value: invalid');

        new DateValidator(['format' => 'php:Y-m-d', 'max' => 'invalid']);
    }
}
