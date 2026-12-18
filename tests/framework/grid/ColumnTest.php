<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\grid;

use PHPUnit\Framework\Attributes\Group;
use yii\data\ArrayDataProvider;
use yii\grid\Column;
use yii\grid\GridView;
use yiiunit\TestCase;

/**
 * Unit tests for {@see Column} header, data, filter and footer cell rendering.
 */
#[Group('grid')]
final class ColumnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    public function testRenderFooterCell(): void
    {
        $column = new Column(
            [
                'footer' => 'Total',
                'footerOptions' => ['class' => 'footer-cell'],
                'grid' => $this->getGrid(),
            ],
        );

        self::assertSame(
            '<td class="footer-cell">Total</td>',
            $column->renderFooterCell(),
            'Footer content must be rendered with its options.',
        );
    }

    public function testRenderFooterCellEmpty(): void
    {
        $column = new Column(['grid' => $this->getGrid()]);

        self::assertSame(
            '<td>&nbsp;</td>',
            $column->renderFooterCell(),
            'Missing footer must render the empty cell placeholder.',
        );
    }

    public function testRenderFooterCellContentWithWhitespaceFooter(): void
    {
        $column = new Column(['footer' => '  ', 'grid' => $this->getGrid()]);

        self::assertSame(
            '<td>&nbsp;</td>',
            $column->renderFooterCell(),
            'Whitespace-only footer must render the empty cell placeholder.',
        );
    }

    public function testRenderDataCellWithClosureContentOptions(): void
    {
        $column = new Column(
            [
                'contentOptions' => static fn ($model, $key, $index, $column): array => ['class' => 'row-' . $index],
                'grid' => $this->getGrid(),
            ],
        );

        self::assertSame(
            '<td class="row-3">&nbsp;</td>',
            $column->renderDataCell(['id' => 1], 1, 3),
            'Content options must be resolved from the callback.',
        );
    }

    public function testRenderFilterCell(): void
    {
        $column = new Column(
            [
                'filterOptions' => ['class' => 'filter'],
                'grid' => $this->getGrid(),
            ],
        );

        self::assertSame(
            '<td class="filter">&nbsp;</td>',
            $column->renderFilterCell(),
            'Filter cell must be rendered with its options.',
        );
    }

    public function testRenderDataCellContentWithCallback(): void
    {
        $column = new Column(
            [
                'content' => static fn ($model, $key, $index, $column): string => $model['name'] . '-' . $key,
                'grid' => $this->getGrid(),
            ],
        );

        self::assertSame(
            '<td>test-k1</td>',
            $column->renderDataCell(['name' => 'test'], 'k1', 0),
            'Cell content must be resolved from the callback.',
        );
    }

    public function testRenderHeaderCellWithEmptyHeader(): void
    {
        $column = new Column(['grid' => $this->getGrid()]);

        self::assertSame(
            '<th>&nbsp;</th>',
            $column->renderHeaderCell(),
            'Missing header must render the empty cell placeholder.',
        );
    }

    public function testRenderHeaderCellWithWhitespaceHeader(): void
    {
        $column = new Column(['header' => '  ', 'grid' => $this->getGrid()]);

        self::assertSame(
            '<th>&nbsp;</th>',
            $column->renderHeaderCell(),
            'Whitespace-only header must render the empty cell placeholder.',
        );
    }

    private function getGrid(): GridView
    {
        return new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [], 'totalCount' => 0]),
            ],
        );
    }
}
