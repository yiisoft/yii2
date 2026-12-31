<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\i18n;

use DateTimeImmutable;
use IntlDateFormatter;
use DateTimeZone;
use DateInterval;
use DateTime;
use yii\i18n\Formatter;
use yiiunit\TestCase;

/**
 * @group i18n
 */
class FormatterDateTest extends TestCase
{
    /**
     * @var Formatter|null
     */
    protected $formatter;

    protected function setUp(): void
    {
        parent::setUp();

        IntlTestHelper::setIntlStatus($this);

        $this->mockApplication([
            'timeZone' => 'UTC',
            'language' => 'ru-RU',
        ]);
        $this->formatter = new Formatter(['locale' => 'en-US']);
        IntlTestHelper::applyIntlStatusToFormatter($this->formatter);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        IntlTestHelper::resetIntlStatus();
        $this->formatter = null;
    }

    public function testFormat(): void
    {
        $value = time();
        $this->assertSame(date('M j, Y', $value), $this->formatter->format($value, 'date'));
        $this->assertSame(date('M j, Y', $value), $this->formatter->format($value, 'DATE'));
        $this->assertSame(date('Y/m/d', $value), $this->formatter->format($value, ['date', 'php:Y/m/d']));
        $this->expectException('\yii\base\InvalidParamException');
        $this->assertSame(date('Y-m-d', $value), $this->formatter->format($value, 'data'));
    }

    public function testIntlAsDate(): void
    {
        $this->testAsDate();
    }

    public function testAsDate(): void
    {
        $value = time();
        $this->assertSame(date('M j, Y', $value), $this->formatter->asDate($value));
        $this->assertSame(date('Y/m/d', $value), $this->formatter->asDate($value, 'php:Y/m/d'));
        $this->assertSame(date('m/d/Y', $value), $this->formatter->asDate($value, 'MM/dd/yyyy'));
        $this->assertSame(date('n/j/y', $value), $this->formatter->asDate($value, 'short'));
        $this->assertSame(date('F j, Y', $value), $this->formatter->asDate($value, 'long'));

        $value = new DateTime();
        $this->assertSame(date('M j, Y', $value->getTimestamp()), $this->formatter->asDate($value));
        $this->assertSame(date('Y/m/d', $value->getTimestamp()), $this->formatter->asDate($value, 'php:Y/m/d'));
        $this->assertSame(date('m/d/Y', $value->getTimestamp()), $this->formatter->asDate($value, 'MM/dd/yyyy'));
        $this->assertSame(date('n/j/y', $value->getTimestamp()), $this->formatter->asDate($value, 'short'));
        $this->assertSame(date('F j, Y', $value->getTimestamp()), $this->formatter->asDate($value, 'long'));

        $value = new DateTimeImmutable();
        $this->assertSame(date('M j, Y', $value->getTimestamp()), $this->formatter->asDate($value));
        $this->assertSame(date('Y/m/d', $value->getTimestamp()), $this->formatter->asDate($value, 'php:Y/m/d'));
        $this->assertSame(date('m/d/Y', $value->getTimestamp()), $this->formatter->asDate($value, 'MM/dd/yyyy'));
        $this->assertSame(date('n/j/y', $value->getTimestamp()), $this->formatter->asDate($value, 'short'));
        $this->assertSame(date('F j, Y', $value->getTimestamp()), $this->formatter->asDate($value, 'long'));

        // empty input
        $this->assertSame('Jan 1, 1970', $this->formatter->asDate(''));
        $this->assertSame('Jan 1, 1970', $this->formatter->asDate(0));
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertSame('Jan 1, 1970', $this->formatter->asDate(false));

        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asDate(null));
    }

    public function testIntlAsDateOtherCalendars(): void
    {
        // Persian calendar
        $this->formatter->locale = 'fa_IR@calendar=persian';
        $this->formatter->calendar = IntlDateFormatter::TRADITIONAL;
        $this->formatter->timeZone = 'UTC';

        $value = 1451606400; // Fri, 01 Jan 2016 00:00:00 (UTC)
        $this->assertSame('۱۳۹۴', $this->formatter->asDate($value, 'php:Y'));

        $value = new DateTime();
        $value->setTimestamp(1451606400); // Fri, 01 Jan 2016 00:00:00 (UTC)
        $this->assertSame('۱۳۹۴', $this->formatter->asDate($value, 'php:Y'));

        $value = new DateTimeImmutable('2016-01-01 00:00:00', new DateTimeZone('UTC'));
        $this->assertSame('۱۳۹۴', $this->formatter->asDate($value, 'php:Y'));

        // Buddhist calendar
        $this->formatter->locale = 'fr_FR@calendar=buddhist';
        $this->formatter->calendar = IntlDateFormatter::TRADITIONAL;
        $this->formatter->timeZone = 'UTC';

        $value = 1451606400; // Fri, 01 Jan 2016 00:00:00 (UTC)
        $this->assertSame('2559', $this->formatter->asDate($value, 'php:Y'));

        $value = new DateTime();
        $value->setTimestamp(1451606400); // Fri, 01 Jan 2016 00:00:00 (UTC)
        $this->assertSame('2559', $this->formatter->asDate($value, 'php:Y'));

        $value = new DateTimeImmutable('2016-01-01 00:00:00', new DateTimeZone('UTC'));
        $this->assertSame('2559', $this->formatter->asDate($value, 'php:Y'));
    }

    public function testIntlAsTime(): void
    {
        $this->testAsTime();

        // empty input
        $this->formatter->locale = 'de-DE';
        $this->assertSame('00:00:00', $this->formatter->asTime(''));
        $this->assertSame('00:00:00', $this->formatter->asTime(0));
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertSame('00:00:00', $this->formatter->asTime(false));
    }

    public function testAsTime(): void
    {
        $value = time();
        $this->assertSameAnyWhitespace(date('g:i:s A', $value), $this->formatter->asTime($value));
        $this->assertSame(date('h:i:s A', $value), $this->formatter->asTime($value, 'php:h:i:s A'));

        $value = new DateTime();
        $this->assertSameAnyWhitespace(date('g:i:s A', $value->getTimestamp()), $this->formatter->asTime($value));
        $this->assertSame(date('h:i:s A', $value->getTimestamp()), $this->formatter->asTime($value, 'php:h:i:s A'));

        $value = new DateTimeImmutable();
        $this->assertSameAnyWhitespace(date('g:i:s A', $value->getTimestamp()), $this->formatter->asTime($value));
        $this->assertSame(date('h:i:s A', $value->getTimestamp()), $this->formatter->asTime($value, 'php:h:i:s A'));

        // empty input
        $this->assertSameAnyWhitespace('12:00:00 AM', $this->formatter->asTime(''));
        $this->assertSameAnyWhitespace('12:00:00 AM', $this->formatter->asTime(0));
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertSameAnyWhitespace('12:00:00 AM', $this->formatter->asTime(false));
        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asTime(null));
    }

    public function testIntlAsDatetime(): void
    {
        $this->testAsDatetime();

        // empty input
        $this->formatter->locale = 'de-DE';
        $this->assertMatchesRegularExpression('~01\.01\.1970,? 00:00:00~', $this->formatter->asDatetime(''));
        $this->assertMatchesRegularExpression('~01\.01\.1970,? 00:00:00~', $this->formatter->asDatetime(0));
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertMatchesRegularExpression('~01\.01\.1970,? 00:00:00~', $this->formatter->asDatetime(false));
    }

    public function testAsDatetime(): void
    {
        $value = time();
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces(date('~M j, Y,? g:i:s A~', $value)),
            $this->sanitizeWhitespaces($this->formatter->asDatetime($value))
        );
        $this->assertSame(date('Y/m/d h:i:s A', $value), $this->formatter->asDatetime($value, 'php:Y/m/d h:i:s A'));

        $value = new DateTime();
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces(date('~M j, Y,? g:i:s A~', $value->getTimestamp())),
            $this->sanitizeWhitespaces($this->formatter->asDatetime($value))
        );
        $this->assertSame(date('Y/m/d h:i:s A', $value->getTimestamp()), $this->formatter->asDatetime($value, 'php:Y/m/d h:i:s A'));

        // empty time
        $value = new DateTime();
        $date = $value->format('Y-m-d');
        $value = new DateTime($date);
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces(date('~M j, Y,? g:i:s A~', $value->getTimestamp())),
            $this->sanitizeWhitespaces($this->formatter->asDatetime($date))
        );
        $this->assertSame(date('Y/m/d h:i:s A', $value->getTimestamp()), $this->formatter->asDatetime($date, 'php:Y/m/d h:i:s A'));

        $value = new DateTimeImmutable();
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces(date('~M j, Y,? g:i:s A~', $value->getTimestamp())),
            $this->sanitizeWhitespaces($this->formatter->asDatetime($value))
        );
        $this->assertSame(date('Y/m/d h:i:s A', $value->getTimestamp()), $this->formatter->asDatetime($value, 'php:Y/m/d h:i:s A'));

        // DATE_ATOM
        $value = time();
        $this->assertEquals(date(DATE_ATOM, $value), $this->formatter->asDatetime($value, 'php:' . DATE_ATOM));

        // empty input
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces('~Jan 1, 1970,? 12:00:00 AM~'),
            $this->sanitizeWhitespaces($this->formatter->asDatetime(''))
        );
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces('~Jan 1, 1970,? 12:00:00 AM~'),
            $this->sanitizeWhitespaces($this->formatter->asDatetime(0))
        );
        $this->assertMatchesRegularExpression(
            $this->sanitizeWhitespaces('~Jan 1, 1970,? 12:00:00 AM~'),
            // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
            $this->sanitizeWhitespaces($this->formatter->asDatetime(false))
        );
        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asDatetime(null));
    }

    public function testIntlAsTimestamp(): void
    {
        $this->testAsTimestamp();
    }

    public function testAsTimestamp(): void
    {
        $value = time();
        $this->assertSame("$value", $this->formatter->asTimestamp($value));
        $this->assertSame("$value", $this->formatter->asTimestamp((string) $value));
        $this->assertSame("$value", $this->formatter->asTimestamp(date('Y-m-d H:i:s', $value)));

        $value = -time();
        $this->assertSame("$value", $this->formatter->asTimestamp($value));
        $this->assertSame("$value", $this->formatter->asTimestamp((string) $value));
        $this->assertSame("$value", $this->formatter->asTimestamp(date('Y-m-d H:i:s', $value)));

        // empty input
        $this->assertSame('0', $this->formatter->asTimestamp(0));
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertSame('0', $this->formatter->asTimestamp(false));
        $this->assertSame('0', $this->formatter->asTimestamp(''));

        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asTimestamp(null));
    }

    public function testIntlDateRangeLow(): void
    {
        // intl does not support high date ranges on 32bit systems, the implementation uses a fallback to PHP formatter
        $this->testDateRangeLow();
    }

    /**
     * Test for dates before 1970.
     * @see https://github.com/yiisoft/yii2/issues/3126
     */
    public function testDateRangeLow(): void
    {
        // https://en.wikipedia.org/wiki/Year_2038_problem
        $this->assertSame('13-12-1901', $this->formatter->asDate('1901-12-13', 'dd-MM-yyyy'));
        $this->assertSame('12-12-1901', $this->formatter->asDate('1901-12-12', 'dd-MM-yyyy'));

        $this->assertSame('12-08-1922', $this->formatter->asDate('1922-08-12', 'dd-MM-yyyy'));
        $this->assertSame('14-01-1732', $this->formatter->asDate('1732-01-14', 'dd-MM-yyyy'));
    }

    public function testIntlDateRangeHigh(): void
    {
        // intl does not support high date ranges on 32bit systems, the implementation uses a fallback to PHP formatter
        $this->testDateRangeHigh();
    }

    /**
     * Test for dates after 2038.
     * @see https://github.com/yiisoft/yii2/issues/3126
     */
    public function testDateRangeHigh(): void
    {
        // https://en.wikipedia.org/wiki/Year_2038_problem
        $this->assertSame('19-01-2038', $this->formatter->asDate('2038-01-19', 'dd-MM-yyyy'));
        $this->assertSame('20-01-2038', $this->formatter->asDate('2038-01-20', 'dd-MM-yyyy'));

        $this->assertSame('17-12-2048', $this->formatter->asDate('2048-12-17', 'dd-MM-yyyy'));
        $this->assertSame('17-12-3048', $this->formatter->asDate('3048-12-17', 'dd-MM-yyyy'));
        $this->assertSame('31-12-9999', $this->formatter->asDate('9999-12-31', 'dd-MM-yyyy'));
    }

    private function buildDateSubIntervals($referenceDate, $intervals)
    {
        $date = new DateTime($referenceDate);
        foreach ($intervals as $interval) {
            $date->sub($interval);
        }

        return $date;
    }

    public function testIntlAsRelativeTime(): void
    {
        $this->testAsRelativeTime();
    }

    public function testAsRelativeTime(): void
    {
        $interval_1_second = new DateInterval('PT1S');
        $interval_244_seconds = new DateInterval('PT244S');
        $interval_1_minute = new DateInterval('PT1M');
        $interval_33_minutes = new DateInterval('PT33M');
        $interval_1_hour = new DateInterval('PT1H');
        $interval_6_hours = new DateInterval('PT6H');
        $interval_1_day = new DateInterval('P1D');
        $interval_89_days = new DateInterval('P89D');
        $interval_1_month = new DateInterval('P1M');
        $interval_5_months = new DateInterval('P5M');
        $interval_1_year = new DateInterval('P1Y');
        $interval_12_years = new DateInterval('P12Y');

        // Pass a DateInterval
        $this->assertSame('a second ago', $this->formatter->asRelativeTime($interval_1_second));
        $this->assertSame('244 seconds ago', $this->formatter->asRelativeTime($interval_244_seconds));
        $this->assertSame('a minute ago', $this->formatter->asRelativeTime($interval_1_minute));
        $this->assertSame('33 minutes ago', $this->formatter->asRelativeTime($interval_33_minutes));
        $this->assertSame('an hour ago', $this->formatter->asRelativeTime($interval_1_hour));
        $this->assertSame('6 hours ago', $this->formatter->asRelativeTime($interval_6_hours));
        $this->assertSame('a day ago', $this->formatter->asRelativeTime($interval_1_day));
        $this->assertSame('89 days ago', $this->formatter->asRelativeTime($interval_89_days));
        $this->assertSame('a month ago', $this->formatter->asRelativeTime($interval_1_month));
        $this->assertSame('5 months ago', $this->formatter->asRelativeTime($interval_5_months));
        $this->assertSame('a year ago', $this->formatter->asRelativeTime($interval_1_year));
        $this->assertSame('12 years ago', $this->formatter->asRelativeTime($interval_12_years));

        // Pass a DateInterval string -> isn't possible
        //    $this->assertSame('a year ago', $this->formatter->asRelativeTime('2007-03-01T13:00:00Z/2008-05-11T15:30:00Z'));
        //    $this->assertSame('a year ago', $this->formatter->asRelativeTime('2007-03-01T13:00:00Z/P1Y2M10DT2H30M'));
        //    $this->assertSame('a year ago', $this->formatter->asRelativeTime('P1Y2M10DT2H30M/2008-05-11T15:30:00Z'));
        //    $this->assertSame('a year ago', $this->formatter->asRelativeTime('P1Y2M10DT2H30M'));
        //    $this->assertSame('94 months ago', $this->formatter->asRelativeTime('P94M'));

        // Force the reference time and pass a past DateTime
        $dateNow = new DateTime('2014-03-13');
        $this->assertSame('a second ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_second]), $dateNow));
        $this->assertSame('4 minutes ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_244_seconds]), $dateNow));
        $this->assertSame('a minute ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_minute]), $dateNow));
        $this->assertSame('33 minutes ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_33_minutes]), $dateNow));
        $this->assertSame('an hour ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_hour]), $dateNow));
        $this->assertSame('6 hours ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_6_hours]), $dateNow));
        $this->assertSame('a day ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_day]), $dateNow));
        $this->assertSame('2 months ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_89_days]), $dateNow));
        $this->assertSame('a month ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_month]), $dateNow));
        $this->assertSame('5 months ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_5_months]), $dateNow));
        $this->assertSame('a year ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_year]), $dateNow));
        $this->assertSame('12 years ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_12_years]), $dateNow));

        // Tricky 31-days month stuff
        // See: https://www.gnu.org/software/tar/manual/html_section/Relative-items-in-date-strings.html
        $dateNow = new DateTime('2014-03-31');
        $dateThen = new DateTime('2014-03-03');
        $this->assertSame('28 days ago', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-31', [$interval_1_month]), $dateNow));
        $this->assertSame('28 days ago', $this->formatter->asRelativeTime($dateThen, $dateNow));
        $dateThen = new DateTime('2014-02-28');
        $this->assertSame('a month ago', $this->formatter->asRelativeTime($dateThen, $dateNow));

        // Invert all the DateIntervals
        $interval_1_second->invert = 1;
        $interval_244_seconds->invert = 1;
        $interval_1_minute->invert = 1;
        $interval_33_minutes->invert = 1;
        $interval_1_hour->invert = 1;
        $interval_6_hours->invert = 1;
        $interval_1_day->invert = 1;
        $interval_89_days->invert = 1;
        $interval_1_month->invert = 1;
        $interval_5_months->invert = 1;
        $interval_1_year->invert = 1;
        $interval_12_years->invert = 1;

        // Pass a inverted DateInterval
        $this->assertSame('in a second', $this->formatter->asRelativeTime($interval_1_second));
        $this->assertSame('in 244 seconds', $this->formatter->asRelativeTime($interval_244_seconds));
        $this->assertSame('in a minute', $this->formatter->asRelativeTime($interval_1_minute));
        $this->assertSame('in 33 minutes', $this->formatter->asRelativeTime($interval_33_minutes));
        $this->assertSame('in an hour', $this->formatter->asRelativeTime($interval_1_hour));
        $this->assertSame('in 6 hours', $this->formatter->asRelativeTime($interval_6_hours));
        $this->assertSame('in a day', $this->formatter->asRelativeTime($interval_1_day));
        $this->assertSame('in 89 days', $this->formatter->asRelativeTime($interval_89_days));
        $this->assertSame('in a month', $this->formatter->asRelativeTime($interval_1_month));
        $this->assertSame('in 5 months', $this->formatter->asRelativeTime($interval_5_months));
        $this->assertSame('in a year', $this->formatter->asRelativeTime($interval_1_year));
        $this->assertSame('in 12 years', $this->formatter->asRelativeTime($interval_12_years));

        // Pass a inverted DateInterval string
        // $this->assertSame('in a year', $this->formatter->asRelativeTime('2008-05-11T15:30:00Z/2007-03-01T13:00:00Z'));

        // Force the reference time and pass a future DateTime
        $dateNow = new DateTime('2014-03-13');
        $this->assertSame('in a second', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_second]), $dateNow));
        $this->assertSame('in 4 minutes', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_244_seconds]), $dateNow));
        $this->assertSame('in a minute', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_minute]), $dateNow));
        $this->assertSame('in 33 minutes', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_33_minutes]), $dateNow));
        $this->assertSame('in an hour', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_hour]), $dateNow));
        $this->assertSame('in 6 hours', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_6_hours]), $dateNow));
        $this->assertSame('in a day', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_day]), $dateNow));
        $this->assertSame('in 2 months', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_89_days]), $dateNow));
        $this->assertSame('in a month', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_month]), $dateNow));
        $this->assertSame('in 5 months', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_5_months]), $dateNow));
        $this->assertSame('in a year', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_1_year]), $dateNow));
        $this->assertSame('in 12 years', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-13', [$interval_12_years]), $dateNow));

        // Tricky 31-days month stuff
        // See: https://www.gnu.org/software/tar/manual/html_section/Relative-items-in-date-strings.html
        $dateNow = new DateTime('2014-03-03');
        $dateThen = new DateTime('2014-03-31');
        $this->assertSame('in a month', $this->formatter->asRelativeTime($this->buildDateSubIntervals('2014-03-03', [$interval_1_month]), $dateNow));
        $this->assertSame('in 28 days', $this->formatter->asRelativeTime($dateThen, $dateNow));

        // just now
        $this->assertSame('just now', $this->formatter->asRelativeTime($t = time(), $t));
        $this->assertSame('just now', $this->formatter->asRelativeTime(0, 0));
        $interval_0_seconds = new DateInterval('PT0S');
        $interval_0_seconds->invert = 1;
        $this->assertSame('just now', $this->formatter->asRelativeTime($interval_0_seconds));

        // empty input
        // @phpstan-ignore argument.type (We intentionally pass `false` here to test the processing of empty values)
        $this->assertSame('just now', $this->formatter->asRelativeTime(false, 0));
        $this->assertSame('just now', $this->formatter->asRelativeTime('', 0));

        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asRelativeTime(null));
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asRelativeTime(null, time()));

        // no reference time
        $now = new DateTime('-1 minute');
        $this->assertSame('a minute ago', $this->formatter->asRelativeTime($now));
    }

    public function testIntlAsDuration(): void
    {
        $this->testAsDuration();
    }

    public function testAsDuration(): void
    {
        $interval_0_seconds = new DateInterval('PT0S');
        $interval_1_second = new DateInterval('PT1S');
        $interval_244_seconds = new DateInterval('PT244S');
        $interval_1_minute = new DateInterval('PT1M');
        $interval_33_minutes = new DateInterval('PT33M');
        $interval_1_hour = new DateInterval('PT1H');
        $interval_6_hours = new DateInterval('PT6H');
        $interval_1_day = new DateInterval('P1D');
        $interval_89_days = new DateInterval('P89D');
        $interval_1_month = new DateInterval('P1M');
        $interval_5_months = new DateInterval('P5M');
        $interval_1_year = new DateInterval('P1Y');
        $interval_12_years = new DateInterval('P12Y');

        // Pass a DateInterval
        $this->assertSame('0 seconds', $this->formatter->asDuration($interval_0_seconds));
        $this->assertSame('1 second', $this->formatter->asDuration($interval_1_second));
        $this->assertSame('244 seconds', $this->formatter->asDuration($interval_244_seconds));
        $this->assertSame('1 minute', $this->formatter->asDuration($interval_1_minute));
        $this->assertSame('33 minutes', $this->formatter->asDuration($interval_33_minutes));
        $this->assertSame('1 hour', $this->formatter->asDuration($interval_1_hour));
        $this->assertSame('6 hours', $this->formatter->asDuration($interval_6_hours));
        $this->assertSame('1 day', $this->formatter->asDuration($interval_1_day));
        $this->assertSame('89 days', $this->formatter->asDuration($interval_89_days));
        $this->assertSame('1 month', $this->formatter->asDuration($interval_1_month));
        $this->assertSame('5 months', $this->formatter->asDuration($interval_5_months));
        $this->assertSame('1 year', $this->formatter->asDuration($interval_1_year));
        $this->assertSame('12 years', $this->formatter->asDuration($interval_12_years));

        // Pass a numeric value
        $this->assertSame('0 seconds', $this->formatter->asDuration(0));
        $this->assertSame('1 second', $this->formatter->asDuration(1));
        $this->assertSame('4 minutes, 4 seconds', $this->formatter->asDuration(244));
        $this->assertSame('1 minute', $this->formatter->asDuration(60));
        $this->assertSame('33 minutes', $this->formatter->asDuration(1980));
        $this->assertSame('1 hour', $this->formatter->asDuration(3600));
        $this->assertSame('6 hours', $this->formatter->asDuration(21600));
        $this->assertSame('1 day', $this->formatter->asDuration(86400));

        // Pass a DateInterval string
        $this->assertSame('1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('2007-03-01T13:00:00Z/2008-05-11T15:30:00Z'));
        $this->assertSame('1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('2007-03-01T13:00:00Z/P1Y2M10DT2H30M'));
        $this->assertSame('1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('P1Y2M10DT2H30M/2008-05-11T15:30:00Z'));
        $this->assertSame('1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('P1Y2M10DT2H30M'));
        $this->assertSame('-1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('P-1Y2M10DT2H30M'));
        $this->assertSame('94 months', $this->formatter->asDuration('P94M'));
        $this->assertSame('-94 months', $this->formatter->asDuration('P-94M'));

        // Invert all the DateIntervals
        $interval_0_seconds->invert = 1;
        $interval_1_second->invert = 1;
        $interval_244_seconds->invert = 1;
        $interval_1_minute->invert = 1;
        $interval_33_minutes->invert = 1;
        $interval_1_hour->invert = 1;
        $interval_6_hours->invert = 1;
        $interval_1_day->invert = 1;
        $interval_89_days->invert = 1;
        $interval_1_month->invert = 1;
        $interval_5_months->invert = 1;
        $interval_1_year->invert = 1;
        $interval_12_years->invert = 1;

        // Pass a inverted DateInterval
        $this->assertSame('0 seconds', $this->formatter->asDuration($interval_0_seconds));
        $this->assertSame('-1 second', $this->formatter->asDuration($interval_1_second));
        $this->assertSame('-244 seconds', $this->formatter->asDuration($interval_244_seconds));
        $this->assertSame('-1 minute', $this->formatter->asDuration($interval_1_minute));
        $this->assertSame('-33 minutes', $this->formatter->asDuration($interval_33_minutes));
        $this->assertSame('-1 hour', $this->formatter->asDuration($interval_1_hour));
        $this->assertSame('-6 hours', $this->formatter->asDuration($interval_6_hours));
        $this->assertSame('-1 day', $this->formatter->asDuration($interval_1_day));
        $this->assertSame('-89 days', $this->formatter->asDuration($interval_89_days));
        $this->assertSame('-1 month', $this->formatter->asDuration($interval_1_month));
        $this->assertSame('-5 months', $this->formatter->asDuration($interval_5_months));
        $this->assertSame('-1 year', $this->formatter->asDuration($interval_1_year));
        $this->assertSame('-12 years', $this->formatter->asDuration($interval_12_years));

        // other options
        $this->assertSame('minus 244 seconds', $this->formatter->asDuration($interval_244_seconds, ' and ', 'minus '));
        $this->assertSame('minus 4 minutes and 4 seconds', $this->formatter->asDuration(-244, ' and ', 'minus '));
        // @phpstan-ignore argument.type (We intentionally pass a float value here to test its processing)
        $this->assertSame('1 second', $this->formatter->asDuration(1.5));

        // Pass a inverted DateInterval string
        $this->assertSame('-1 year, 2 months, 10 days, 2 hours, 30 minutes', $this->formatter->asDuration('2008-05-11T15:30:00Z/2007-03-01T13:00:00Z'));

        // null display
        $this->assertSame($this->formatter->nullDisplay, $this->formatter->asDuration(null));
    }

    public static function dateInputs(): array
    {
        return [
            ['2015-01-01 00:00:00', '2014-13-01 00:00:00'],
            [false, 'asdfg', 'yii\base\InvalidParamException'],
//            [(string)strtotime('now'), 'now'], // fails randomly
        ];
    }

    /**
     * @dataProvider dateInputs
     * @param mixed $expected
     * @param mixed $value
     * @param mixed|null $expectedException
     */
    public function testIntlDateInput($expected, string $value, ?string $expectedException = null): void
    {
        $this->testDateInput($expected, $value, $expectedException);
    }

    /**
     * @dataProvider dateInputs
     * @param mixed $expected
     * @param mixed $value
     * @param mixed|null $expectedException
     */
    public function testDateInput($expected, string $value, ?string $expectedException = null): void
    {
        if ($expectedException !== null) {
            $this->expectException($expectedException);
        }
        $this->assertSame($expected, $this->formatter->asDate($value, 'yyyy-MM-dd HH:mm:ss'));
        $this->assertSame($expected, $this->formatter->asTime($value, 'yyyy-MM-dd HH:mm:ss'));
        $this->assertSame($expected, $this->formatter->asDatetime($value, 'yyyy-MM-dd HH:mm:ss'));
    }

    public static function provideTimezones(): array
    {
        return [
            ['UTC'],
            ['Europe/Berlin'],
            ['America/Jamaica'],
            // these two are near the International Date Line on different sides
            ['Pacific/Kiritimati'],
            ['Pacific/Honolulu'],
        ];
    }

    /**
     * Provide default timezones times input date value.
     */
    public function provideTimesAndTz()
    {
        $utc = new DateTimeZone('UTC');
        $berlin = new DateTimeZone('Europe/Berlin');
        $result = [];
        foreach ($this->provideTimezones() as $tz) {
            $result[] = [$tz[0], 1407674460,                          1388580060];
            $result[] = [$tz[0], '2014-08-10 12:41:00',               '2014-01-01 12:41:00'];
            $result[] = [$tz[0], '2014-08-10 12:41:00 UTC',           '2014-01-01 12:41:00 UTC'];
            $result[] = [$tz[0], '2014-08-10 14:41:00 Europe/Berlin', '2014-01-01 13:41:00 Europe/Berlin'];
            $result[] = [$tz[0], '2014-08-10 14:41:00 CEST',          '2014-01-01 13:41:00 CET'];
            $result[] = [$tz[0], '2014-08-10 14:41:00+0200',          '2014-01-01 13:41:00+0100'];
            $result[] = [$tz[0], '2014-08-10 14:41:00+02:00',         '2014-01-01 13:41:00+01:00'];
            $result[] = [$tz[0], '2014-08-10 14:41:00 +0200',         '2014-01-01 13:41:00 +0100'];
            $result[] = [$tz[0], '2014-08-10 14:41:00 +02:00',        '2014-01-01 13:41:00 +01:00'];
            $result[] = [$tz[0], '2014-08-10T14:41:00+02:00',         '2014-01-01T13:41:00+01:00']; // ISO 8601
            $result[] = [$tz[0], new DateTime('2014-08-10 12:41:00', $utc), new DateTime('2014-01-01 12:41:00', $utc)];
            $result[] = [$tz[0], new DateTime('2014-08-10 14:41:00', $berlin), new DateTime('2014-01-01 13:41:00', $berlin)];
            $result[] = [$tz[0], new DateTimeImmutable('2014-08-10 12:41:00', $utc), new DateTimeImmutable('2014-01-01 12:41:00', $utc)];
            $result[] = [$tz[0], new DateTimeImmutable('2014-08-10 14:41:00', $berlin), new DateTimeImmutable('2014-01-01 13:41:00', $berlin)];
        }

        return $result;
    }

    /**
     * Test timezones with input date and time in other timezones.
     * @dataProvider provideTimesAndTz
     * @param string $defaultTz
     * @param mixed $inputTimeDst
     * @param mixed $inputTimeNonDst
     */
    public function testIntlTimezoneInput($defaultTz, $inputTimeDst, $inputTimeNonDst): void
    {
        $this->testTimezoneInput($defaultTz, $inputTimeDst, $inputTimeNonDst);
    }

    /**
     * Test timezones with input date and time in other timezones.
     * @dataProvider provideTimesAndTz
     * @param string $defaultTz
     * @param mixed $inputTimeDst
     * @param mixed $inputTimeNonDst
     */
    public function testTimezoneInput($defaultTz, $inputTimeDst, $inputTimeNonDst): void
    {
        date_default_timezone_set($defaultTz); // formatting has to be independent of the default timezone set by PHP
        $this->formatter->datetimeFormat = 'yyyy-MM-dd HH:mm:ss';
        $this->formatter->dateFormat = 'yyyy-MM-dd';
        $this->formatter->timeFormat = 'HH:mm:ss';

        // daylight saving time
        $this->formatter->timeZone = 'UTC';
        $this->assertSame('2014-08-10 12:41:00', $this->formatter->asDatetime($inputTimeDst));
        $this->assertSame('2014-08-10', $this->formatter->asDate($inputTimeDst));
        $this->assertSame('12:41:00', $this->formatter->asTime($inputTimeDst));
        $this->assertSame('1407674460', $this->formatter->asTimestamp($inputTimeDst));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertSame('2014-08-10 14:41:00', $this->formatter->asDatetime($inputTimeDst));
        $this->assertSame('2014-08-10', $this->formatter->asDate($inputTimeDst));
        $this->assertSame('14:41:00', $this->formatter->asTime($inputTimeDst));
        $this->assertSame('1407674460', $this->formatter->asTimestamp($inputTimeDst));

        // non daylight saving time
        $this->formatter->timeZone = 'UTC';
        $this->assertSame('2014-01-01 12:41:00', $this->formatter->asDatetime($inputTimeNonDst));
        $this->assertSame('2014-01-01', $this->formatter->asDate($inputTimeNonDst));
        $this->assertSame('12:41:00', $this->formatter->asTime($inputTimeNonDst));
        $this->assertSame('1388580060', $this->formatter->asTimestamp($inputTimeNonDst));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertSame('2014-01-01 13:41:00', $this->formatter->asDatetime($inputTimeNonDst));
        $this->assertSame('2014-01-01', $this->formatter->asDate($inputTimeNonDst));
        $this->assertSame('13:41:00', $this->formatter->asTime($inputTimeNonDst));
        $this->assertSame('1388580060', $this->formatter->asTimestamp($inputTimeNonDst));

        // tests for relative time
        if ($inputTimeDst !== 1407674460 && !is_object($inputTimeDst)) {
            $this->assertSame('3 hours ago', $this->formatter->asRelativeTime($inputTimeDst, $relativeTime = str_replace(['14:41', '12:41'], ['17:41', '15:41'], $inputTimeDst)));
            $this->assertSame('in 3 hours', $this->formatter->asRelativeTime($relativeTime, $inputTimeDst));
            $this->assertSame('3 hours ago', $this->formatter->asRelativeTime($inputTimeNonDst, $relativeTime = str_replace(['13:41', '12:41'], ['16:41', '15:41'], $inputTimeNonDst)));
            $this->assertSame('in 3 hours', $this->formatter->asRelativeTime($relativeTime, $inputTimeNonDst));
        }
    }

    public function testIntlTimezoneInputNonDefault(): void
    {
        $this->testTimezoneInputNonDefault();
    }

    /**
     * Test timezones with input date and time in other timezones.
     */
    public function testTimezoneInputNonDefault(): void
    {
        $this->formatter->datetimeFormat = 'yyyy-MM-dd HH:mm:ss';
        $this->formatter->dateFormat = 'yyyy-MM-dd';
        $this->formatter->timeFormat = 'HH:mm:ss';

        $this->formatter->timeZone = 'UTC';
        $this->formatter->defaultTimeZone = 'UTC';
        $this->assertSame('2014-08-10 12:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00'));
        $this->assertSame('12:41:00', $this->formatter->asTime('2014-08-10 12:41:00'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 12:41:00'));

        $this->assertSame('2014-08-10 10:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('10:41:00', $this->formatter->asTime('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 14:41:00 Europe/Berlin'));

        $this->formatter->timeZone = 'Europe/Berlin';
        $this->formatter->defaultTimeZone = 'Europe/Berlin';
        $this->assertSame('2014-08-10 12:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00'));
        $this->assertSame('12:41:00', $this->formatter->asTime('2014-08-10 12:41:00'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 14:41:00'));

        $this->assertSame('2014-08-10 12:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('12:41:00', $this->formatter->asTime('2014-08-10 12:41:00 Europe/Berlin'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 14:41:00 Europe/Berlin'));

        $this->formatter->timeZone = 'UTC';
        $this->formatter->defaultTimeZone = 'Europe/Berlin';
        $this->assertSame('2014-08-10 10:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00'));
        $this->assertSame('10:41:00', $this->formatter->asTime('2014-08-10 12:41:00'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 14:41:00'));

        $this->assertSame('2014-08-10 12:41:00', $this->formatter->asDatetime('2014-08-10 12:41:00 UTC'));
        $this->assertSame('2014-08-10', $this->formatter->asDate('2014-08-10 12:41:00 UTC'));
        $this->assertSame('12:41:00', $this->formatter->asTime('2014-08-10 12:41:00 UTC'));
        $this->assertSame('1407674460', $this->formatter->asTimestamp('2014-08-10 12:41:00 UTC'));
    }

    public function testIntlDateOnlyValues(): void
    {
        $this->testDateOnlyValues();
    }

    public function testDateOnlyValues(): void
    {
        date_default_timezone_set('Pacific/Kiritimati');
        // timezones with exactly 24h difference, ensure this test does not fail on a certain time
        $this->formatter->defaultTimeZone = 'Pacific/Kiritimati'; // always UTC+14
        $this->formatter->timeZone = 'Pacific/Honolulu'; // always UTC-10

        // when timezone conversion is made on this date, it will result in 2014-07-31 to be returned.
        // ensure this does not happen on date only values
        $this->assertSame('2014-08-01', $this->formatter->asDate('2014-08-01', 'yyyy-MM-dd'));

        date_default_timezone_set('Pacific/Honolulu');
        $this->formatter->defaultTimeZone = 'Pacific/Honolulu'; // always UTC-10
        $this->formatter->timeZone = 'Pacific/Kiritimati'; // always UTC+14
        $this->assertSame('2014-08-01', $this->formatter->asDate('2014-08-01', 'yyyy-MM-dd'));
    }

    public function testIntlTimeOnlyValues()
    {
        $this->testTimeOnlyValues();
    }

    /**
     * Prevent timezone conversion for time-only values.
     *
     * @see https://github.com/yiisoft/yii2/issues/13343
     */
    public function testTimeOnlyValues(): void
    {
        $this->formatter->defaultTimeZone = 'UTC';
        $this->formatter->timeZone = 'Europe/Zurich'; // UTC+1 (DST UTC+2)

        // time-only value, do not convert
        $this->assertSame('12:00:00', $this->formatter->asTime('12:00', 'HH:mm:ss'));
        $this->assertSame('12:00:00', $this->formatter->asTime('12:00:00', 'HH:mm:ss'));
        // full info, convert
        $this->assertSame('13:00:00', $this->formatter->asTime('07.01.2017 12:00:00', 'HH:mm:ss'));
        $this->assertSame('14:00:00', $this->formatter->asTime('29.06.2017 12:00:00', 'HH:mm:ss'));

        // timezone conversion expected with asDatetime() and asDate() with time-only value
        $this->assertNotSame('12:00:00', $this->formatter->asDatetime('12:00:00', 'HH:mm:ss'));
        $this->assertNotSame('12:00:00', $this->formatter->asDate('12:00:00', 'HH:mm:ss'));
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/15286
     */
    public function testTimeWithTimezoneInfo(): void
    {
        $this->formatter->defaultTimeZone = 'UTC';
        $this->formatter->timeZone = 'Etc/GMT-3';

        $time = '16:22:00.44297+03';

        $this->formatter->timeFormat = 'php:H:i:s';
        $this->assertSame('16:22:00', $this->formatter->asTime($time));

        $this->formatter->timeFormat = 'HH:mm:ss';
        $this->assertSame('16:22:00', $this->formatter->asTime($time));
    }

    public function testIntlTimeWithTimezoneInfo(): void
    {
        $this->testTimeWithTimezoneInfo();
    }

    /**
     * @see https://github.com/yiisoft/yii2/issues/6263.
     *
     * it is a PHP bug: https://bugs.php.net/bug.php?id=45543
     * Fixed in this commit: https://github.com/php/php-src/commit/22dba2f5f3211efe6c3b9bb24734c811ca64c68c#diff-7b738accc3d60f74c259da18588ddc5dL2996
     * Fixed in PHP >5.4.26 and >5.5.10. https://3v4l.org/mlZX7
     *
     * @dataProvider provideTimezones
     * @param string $dtz
     */
    public function testIssue6263(string $dtz): void
    {
        $this->formatter->defaultTimeZone = $dtz;

        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('24.11.2014 11:48:53', $this->formatter->format(1416829733, ['date', 'php:d.m.Y H:i:s']));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('24.11.2014 12:48:53', $this->formatter->format(1416829733, ['date', 'php:d.m.Y H:i:s']));

        $this->assertFalse(DateTime::createFromFormat('Y-m-d', '1416829733'));
        $this->assertFalse(DateTime::createFromFormat('Y-m-d', '2014-05-08 12:48:53'));
        $this->assertFalse(DateTime::createFromFormat('Y-m-d H:i:s', '1416829733'));
        $this->assertFalse(DateTime::createFromFormat('Y-m-d H:i:s', '2014-05-08'));
    }

    public function testIntlInputFractionSeconds(): void
    {
        $this->testInputFractionSeconds();
    }

    public function testInputFractionSeconds(): void
    {
        $this->formatter->defaultTimeZone = 'UTC';

        $timeStamp = '2015-04-28 10:06:15.000000';
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('2015-04-28 10:06:15+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('2015-04-28 12:06:15+0200', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));

        $timeStamp = '2015-04-28 10:06:15';
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('2015-04-28 10:06:15+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('2015-04-28 12:06:15+0200', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
    }

    public function testIntlInputUnixTimestamp(): void
    {
        $this->testInputUnixTimestamp();
    }

    public function testInputUnixTimestamp(): void
    {
        $this->formatter->defaultTimeZone = 'UTC';
        $timeStamp = 1431907200;
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('2015-05-18 00:00:00+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('2015-05-18 02:00:00+0200', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));

        $this->formatter->defaultTimeZone = 'Europe/Berlin';
        $timeStamp = 1431907200;
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('2015-05-18 00:00:00+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('2015-05-18 02:00:00+0200', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));

        $this->formatter->defaultTimeZone = 'UTC';
        $timeStamp = -1431907200;
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('1924-08-17 00:00:00+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('1924-08-17 01:00:00+0100', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));

        $this->formatter->defaultTimeZone = 'Europe/Berlin';
        $timeStamp = -1431907200;
        $this->formatter->timeZone = 'UTC';
        $this->assertEquals('1924-08-17 00:00:00+0000', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
        $this->formatter->timeZone = 'Europe/Berlin';
        $this->assertEquals('1924-08-17 01:00:00+0100', $this->formatter->asDateTime($timeStamp, 'yyyy-MM-dd HH:mm:ssZ'));
    }
}
