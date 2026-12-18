<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\i18n;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Yii;
use yiiunit\TestCase;

/**
 * Checks the translations in `framework/messages`.
 */
#[Group('i18n')]
final class FrameworkMessagesTest extends TestCase
{
    /**
     * @return array<string, array{string, array<string, int>, string}>
     */
    public static function serbianMessageProvider(): array
    {
        return [
            'pagination uses one for 21 items' => [
                'Showing <b>{begin, number}-{end, number}</b> of <b>{totalCount, number}</b> '
                    . '{totalCount, plural, one{item} other{items}}.',
                ['begin' => 1, 'end' => 10, 'totalCount' => 21],
                'Приказано <b>1-10</b> од <b>21</b> ставке.',
            ],
            'upload limit uses few for two files' => [
                'You can upload at most {limit, number} {limit, plural, one{file} other{files}}.',
                ['limit' => 2],
                'Можете поставити највише 2 фајла.',
            ],
            'relative time uses few for two seconds' => [
                'in {delta, plural, =1{a second} other{# seconds}}',
                ['delta' => 2],
                'за 2 секунде',
            ],
        ];
    }

    /**
     * @param array<string, int> $params
     */
    #[DataProvider('serbianMessageProvider')]
    public function testSerbianPluralTranslations(string $message, array $params, string $expected): void
    {
        $this->mockApplication();

        self::assertSame(
            $expected,
            Yii::t('yii', $message, $params, 'sr'),
            'Serbian translation must select the plural form for the count.',
        );
    }
}
