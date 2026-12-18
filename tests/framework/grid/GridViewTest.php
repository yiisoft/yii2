<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\grid;

use Exception;
use Yii;
use yii\base\BaseObject;
use yii\base\InvalidConfigException;
use yii\data\ActiveDataProvider;
use yii\data\ArrayDataProvider;
use yii\db\Connection;
use yii\grid\DataColumn;
use yii\grid\GridView;
use yii\helpers\FileHelper;
use yii\i18n\Formatter;
use yii\web\UrlManager;
use yii\web\View;
use yiiunit\data\ar\NoAutoLabels;
use yiiunit\data\base\RulesModel;
use yiiunit\framework\widgets\ClientScriptDispatchTestTrait;
use yiiunit\TestCase;

/**
 * @author Evgeniy Tkachenko <et.coder@gmail.com>
 * @group grid
 */
class GridViewTest extends TestCase
{
    use ClientScriptDispatchTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockApplication([
            'components' => [
                'assetManager' => [
                    'bundles' => [
                        'yii\grid\GridViewAsset' => false,
                        'yii\web\JqueryAsset' => false,
                    ],
                ],
            ],
        ]);
        Yii::setAlias('@webroot', '@yiiunit/runtime');
        Yii::setAlias('@web', 'http://localhost/');
        FileHelper::createDirectory(Yii::getAlias('@webroot/assets'));
    }

    protected function createWidgetInstance(array $config = []): BaseObject
    {
        return new GridView(
            array_merge(['dataProvider' => new ArrayDataProvider(['allModels' => []])], $config),
        );
    }

    protected function triggerClientScriptDispatch(BaseObject $widget): void
    {
        /** @var GridView $widget */
        // `GridView::run()` also calls `parent::run()` which renders the grid; suppress the HTML so the test output
        // stays clean.
        ob_start();

        try {
            $widget->run();
        } finally {
            ob_end_clean();
        }
    }

    /**
     * @return array
     */
    public static function emptyDataProvider(): array
    {
        return [
            [null, 'No results found.'],
            ['Empty', 'Empty'],
            // https://github.com/yiisoft/yii2/issues/13352
            [false, ''],
        ];
    }

    /**
     * @dataProvider emptyDataProvider
     *
     * @param bool|string|null $emptyText The empty text.
     * @param string $expectedText The expected text.
     *
     * @throws Exception
     */
    public function testEmpty(bool|string|null $emptyText, mixed $expectedText): void
    {
        $html = GridView::widget([
            'id' => 'grid',
            'dataProvider' => new ArrayDataProvider(['allModels' => []]),
            'showHeader' => false,
            'emptyText' => $emptyText,
            'options' => [],
            'tableOptions' => [],
            'view' => new View(),
            'filterUrl' => '/',
        ]);
        $html = preg_replace("/\r|\n/", '', $html);

        if ($expectedText) {
            $emptyRowHtml = "<tr><td colspan=\"0\"><div class=\"empty\">{$expectedText}</div></td></tr>";
        } else {
            $emptyRowHtml = '';
        }
        $expectedHtml = "<div id=\"grid\"><table><tbody>{$emptyRowHtml}</tbody></table></div>";

        $this->assertEquals($expectedHtml, $html);
    }

    public function testGuessColumns(): void
    {
        $row = ['id' => 1, 'name' => 'Name1', 'value' => 'Value1', 'description' => 'Description1'];

        $grid = new GridView([
            'dataProvider' => new ArrayDataProvider(
                [
                    'allModels' => [
                        $row,
                    ],
                ]
            ),
        ]);

        $columns = $grid->columns;
        $this->assertCount(count($row), $columns);

        foreach ($columns as $index => $column) {
            $this->assertInstanceOf(DataColumn::class, $column);
            $this->assertArrayHasKey($column->attribute, $row);
        }

        $row = [...$row, 'relation' => ['id' => 1, 'name' => 'RelationName']];
        $row = [...$row, 'otherRelation' => (object) $row['relation']];

        $grid = new GridView([
            'dataProvider' => new ArrayDataProvider(
                [
                    'allModels' => [
                        $row,
                    ],
                ]
            ),
        ]);

        $columns = $grid->columns;
        $this->assertCount(count($row) - 2, $columns);

        foreach ($columns as $index => $column) {
            $this->assertInstanceOf(DataColumn::class, $column);
            $this->assertArrayHasKey($column->attribute, $row);
            $this->assertNotEquals('relation', $column->attribute);
            $this->assertNotEquals('otherRelation', $column->attribute);
        }
    }

    /**
     * @throws Exception
     */
    public function testFooter(): void
    {
        $config = [
            'id'           => 'grid',
            'dataProvider' => new ArrayDataProvider(['allModels' => []]),
            'showHeader'   => false,
            'showFooter'   => true,
            'options'      => [],
            'tableOptions' => [],
            'view'         => new View(),
            'filterUrl'    => '/',
        ];

        $html = GridView::widget($config);
        $html = preg_replace("/\r|\n/", '', $html);

        $this->assertTrue(preg_match('/<\/tfoot><tbody>/', $html) === 1);

        // Place footer after body
        $config['placeFooterAfterBody'] = true;

        $html = GridView::widget($config);
        $html = preg_replace("/\r|\n/", '', $html);

        $this->assertTrue(preg_match('/<\/tbody><tfoot>/', $html) === 1);
    }

    public function testHeaderLabels(): void
    {
        // Ensure GridView does not call Model::generateAttributeLabel() to generate labels unless the labels are explicitly used.
        $this->mockApplication([
            'components' => [
                'db' => [
                    'class' => Connection::class,
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ]);

        NoAutoLabels::$db = Yii::$app->getDb();
        Yii::$app->getDb()->createCommand()->createTable(NoAutoLabels::tableName(), ['attr1' => 'int', 'attr2' => 'int'])->execute();

        $urlManager = new UrlManager([
            'baseUrl' => '/',
            'scriptUrl' => '/index.php',
        ]);

        $grid = new GridView([
            'dataProvider' => new ActiveDataProvider([
                'query' => NoAutoLabels::find(),
            ]),
            'columns' => [
                'attr1',
                'attr2:text:Label for attr2',
            ],
        ]);

        $gridDataProvider = $grid->dataProvider;
        $this->assertInstanceOf(ActiveDataProvider::class, $gridDataProvider);

        // NoAutoLabels::generateAttributeLabel() should not be called.
        $gridDataProvider->setSort([
            'route' => '/',
            'urlManager' => $urlManager,
        ]);
        $grid->renderTableHeader();

        // NoAutoLabels::generateAttributeLabel() should not be called.
        $gridDataProvider->setSort([
            'route' => '/',
            'urlManager' => $urlManager,
            'attributes' => ['attr1', 'attr2'],
        ]);
        $grid->renderTableHeader();
        // If NoAutoLabels::generateAttributeLabel() has not been called no exception will be thrown meaning this test passed successfully.
    }

    public function testFormatterAsArray(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => []]),
                'formatter' => ['class' => Formatter::class, 'nullDisplay' => 'N/A'],
            ],
        );

        self::assertInstanceOf(
            Formatter::class,
            $grid->formatter,
            'Formatter configuration must be materialized.',
        );
        self::assertSame(
            'N/A',
            $grid->formatter->nullDisplay,
            'Formatter configuration must be applied.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenFormatterIsInvalid(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'The "formatter" property must be either a Format object or a configuration array.',
        );

        new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => []]),
                'formatter' => 'invalid',
            ],
        );
    }

    public function testRenderErrorsWithErrors(): void
    {
        $model = new RulesModel(['rules' => [['name', 'required']]]);

        $model->validate();

        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => []]),
                'filterModel' => $model,
            ],
        );

        self::assertStringContainsString(
            'error-summary',
            $grid->renderErrors(),
            'Filter model errors must be rendered as an error summary.',
        );
    }

    public function testRenderErrorsWithoutErrors(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => []]),
                'filterModel' => new RulesModel(),
            ],
        );

        self::assertSame(
            '',
            $grid->renderErrors(),
            'Filter model without errors must render nothing.',
        );
    }

    public function testRenderErrorsWithoutFilterModel(): void
    {
        $grid = new GridView(['dataProvider' => new ArrayDataProvider(['allModels' => []])]);

        self::assertSame(
            '',
            $grid->renderErrors(),
            'Grid without filter model must render no errors.',
        );
    }

    public function testRenderSectionErrors(): void
    {
        $grid = new GridView(['dataProvider' => new ArrayDataProvider(['allModels' => []])]);

        self::assertSame(
            '',
            $grid->renderSection('{errors}'),
            'Errors section must delegate to the error renderer.',
        );
    }

    public function testRenderCaption(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => []]),
                'caption' => 'Test Caption',
                'captionOptions' => ['class' => 'caption'],
            ],
        );

        self::assertSame(
            '<caption class="caption">Test Caption</caption>',
            $grid->renderCaption(),
            'Caption must be rendered with its options.',
        );
    }

    public function testRenderCaptionEmpty(): void
    {
        $grid = new GridView(['dataProvider' => new ArrayDataProvider(['allModels' => []])]);

        self::assertFalse(
            $grid->renderCaption(),
            "Missing caption must yield 'false'.",
        );
    }

    public function testRenderColumnGroup(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => [
                    ['attribute' => 'id', 'options' => ['style' => 'width:100px']],
                ],
            ],
        );

        $result = $grid->renderColumnGroup();

        self::assertStringContainsString(
            '<colgroup>',
            $result,
            'Column options must produce a column group.',
        );
        self::assertStringContainsString(
            'width:100px',
            $result,
            'Column options must be rendered on the column element.',
        );
    }

    public function testRenderColumnGroupReturnsFalse(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => ['id'],
            ],
        );

        self::assertFalse(
            $grid->renderColumnGroup(),
            "Columns without options must yield 'false'.",
        );
    }

    public function testRenderTableHeaderWithFilterPosHeader(): void
    {
        $model = new RulesModel(['rules' => [['name', 'safe']]]);
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
                'filterModel' => $model,
                'filterPosition' => GridView::FILTER_POS_HEADER,
                'filterRowOptions' => ['id' => 'test-filters', 'class' => 'filters'],
            ],
        );

        self::assertSame(
            <<<'HTML'
            <thead>
            <tr id="test-filters" class="filters"><td><input type="text" name="RulesModel[name]"></td></tr><tr><th>Name</th></tr>
            </thead>
            HTML,
            $grid->renderTableHeader(),
            'Filter row must precede the header row.',
        );
    }

    public function testRenderTableFooterWithFilterPosFooter(): void
    {
        $model = new RulesModel(['rules' => [['name', 'safe']]]);
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
                'filterModel' => $model,
                'showFooter' => true,
                'filterPosition' => GridView::FILTER_POS_FOOTER,
                'filterRowOptions' => ['id' => 'test-filters', 'class' => 'filters'],
            ],
        );

        self::assertSame(
            <<<'HTML'
            <tfoot>
            <tr><td>&nbsp;</td></tr><tr id="test-filters" class="filters"><td><input type="text" name="RulesModel[name]"></td></tr>
            </tfoot>
            HTML,
            $grid->renderTableFooter(),
            'Filter row must follow the footer row.',
        );
    }

    public function testRenderFilters(): void
    {
        $model = new RulesModel(['rules' => [['name', 'safe']]]);
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
                'filterModel' => $model,
                'filterRowOptions' => ['id' => 'test-filters', 'class' => 'filters'],
            ],
        );

        self::assertSame(
            '<tr id="test-filters" class="filters"><td><input type="text" name="RulesModel[name]"></td></tr>',
            $grid->renderFilters(),
            'Filter row must contain one input per column.',
        );
    }

    public function testRenderFiltersWithoutFilterModel(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
            ],
        );

        self::assertSame(
            '',
            $grid->renderFilters(),
            'Grid without filter model must render no filter row.',
        );
    }

    public function testBeforeRowAndAfterRow(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1], ['id' => 2]]]),
                'columns' => ['id'],
                'beforeRow' => static fn ($model, $key, $index, $grid): string
                    => '<tr class="before"><td>Before ' . $model['id'] . '</td></tr>',
                'afterRow' => static fn ($model, $key, $index, $grid): string
                    => '<tr class="after"><td>After ' . $model['id'] . '</td></tr>',
            ],
        );

        $result = $grid->renderTableBody();

        self::assertStringContainsString(
            'Before 1',
            $result,
            'Before-row content must be rendered for the first model.',
        );
        self::assertStringContainsString(
            'After 1',
            $result,
            'After-row content must be rendered for the first model.',
        );
        self::assertStringContainsString(
            'Before 2',
            $result,
            'Before-row content must be rendered for the second model.',
        );
        self::assertStringContainsString(
            'After 2',
            $result,
            'After-row content must be rendered for the second model.',
        );
    }

    public function testBeforeRowReturnsEmpty(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => ['id'],
                'beforeRow' => static fn ($model, $key, $index, $grid): string => '',
                'afterRow' => static fn ($model, $key, $index, $grid): string => '',
            ],
        );

        self::assertStringNotContainsString(
            'before',
            $grid->renderTableBody(),
            'Empty callback results must add no rows.',
        );
    }

    public function testClosureRowOptions(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => ['id'],
                'rowOptions' => static fn ($model, $key, $index, $grid): array => ['class' => 'row-' . $model['id']],
            ],
        );

        self::assertSame(
            '<tr class="row-1" data-key="k1"><td>1</td></tr>',
            $grid->renderTableRow(['id' => 1], 'k1', 0),
            'Row options must be resolved from the callback.',
        );
    }

    public function testInitColumnsWithArrayConfig(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => [
                    ['class' => DataColumn::class, 'attribute' => 'id'],
                ],
            ],
        );

        self::assertCount(
            1,
            $grid->columns,
            'Each column configuration must create one column.',
        );
        self::assertInstanceOf(
            DataColumn::class,
            $grid->columns[0],
            'Column configuration must be materialized.',
        );
    }

    public function testInitColumnsRemovesInvisible(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1, 'name' => 'test', 'age' => 42]]]),
                'columns' => [
                    'id',
                    ['attribute' => 'name', 'visible' => false],
                    'age',
                ],
            ],
        );

        self::assertCount(
            2,
            $grid->columns,
            'Invisible columns must be removed.',
        );
        self::assertSame(
            ['id', 'age'],
            array_values(array_map(static fn ($column) => $column->attribute, $grid->columns)),
            'Visible columns must keep their order.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenColumnFormatIsInvalid(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            'The column must be specified in the format of "attribute", "attribute:format" or "attribute:format:label"',
        );

        new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]]]),
                'columns' => [''],
            ],
        );
    }

    public function testRenderTableHeaderWithFilterPosBody(): void
    {
        $model = new RulesModel(['rules' => [['name', 'safe']]]);
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
                'filterModel' => $model,
                'filterPosition' => GridView::FILTER_POS_BODY,
                'filterRowOptions' => ['id' => 'test-filters', 'class' => 'filters'],
            ],
        );

        self::assertSame(
            <<<'HTML'
            <thead>
            <tr><th>Name</th></tr><tr id="test-filters" class="filters"><td><input type="text" name="RulesModel[name]"></td></tr>
            </thead>
            HTML,
            $grid->renderTableHeader(),
            'Filter row must follow the header row.',
        );
    }

    public function testCreateDataColumnParsing(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name:html:My Label'],
            ],
        );

        $column = $grid->columns[0];

        self::assertInstanceOf(
            DataColumn::class,
            $column,
            'Shortcut column must create a data column.',
        );
        self::assertSame(
            'name',
            $column->attribute,
            'Attribute must be parsed from the shortcut.',
        );
        self::assertSame(
            'html',
            $column->format,
            'Format must be parsed from the shortcut.',
        );
        self::assertSame(
            'My Label',
            $column->label,
            'Label must be parsed from the shortcut.',
        );
    }

    public function testCreateDataColumnWithFormatOnly(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name:html'],
            ],
        );

        $column = $grid->columns[0];

        self::assertSame(
            'name',
            $column->attribute,
            'Attribute must be parsed from the shortcut.',
        );
        self::assertSame(
            'html',
            $column->format,
            'Format must be parsed from the shortcut.',
        );
        self::assertNull(
            $column->label,
            "Missing label must stay 'null'.",
        );
    }

    public function testCreateDataColumnDefaultFormat(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['name' => 'test']]]),
                'columns' => ['name'],
            ],
        );

        $column = $grid->columns[0];

        self::assertSame(
            'name',
            $column->attribute,
            'Attribute must be parsed from the shortcut.',
        );
        self::assertSame(
            'text',
            $column->format,
            "Missing format must default to 'text'.",
        );
        self::assertNull(
            $column->label,
            "Missing label must stay 'null'.",
        );
    }

    public function testRenderItemsWithCaption(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(['allModels' => [['id' => 1]], 'pagination' => false]),
                'columns' => ['id'],
                'caption' => 'My Caption',
                'showHeader' => false,
                'showFooter' => false,
                'tableOptions' => ['class' => 'grid-table'],
            ],
        );

        self::assertSame(
            <<<'HTML'
            <table class="grid-table"><caption>My Caption</caption>
            <tbody>
            <tr data-key="0"><td>1</td></tr>
            </tbody></table>
            HTML,
            $grid->renderItems(),
            'Caption must be rendered inside the table before the body.',
        );
    }

    public function testGuessColumnsWithStringableObject(): void
    {
        $row = [
            123 => 'value',
            'obj' => new class {
                public function __toString(): string
                {
                    return 'str';
                }
            },
        ];
        $grid = new GridView(['dataProvider' => new ArrayDataProvider(['allModels' => [$row]])]);

        self::assertCount(
            2,
            $grid->columns,
            'Scalar and stringable values must both produce columns.',
        );
        self::assertSame(
            '123',
            $grid->columns[0]->attribute,
            'Integer key must be cast to a string attribute.',
        );
        self::assertSame(
            'obj',
            $grid->columns[1]->attribute,
            'Stringable object must produce a column.',
        );
    }

    public function testRenderTableBodyWithNonSequentialModelKeys(): void
    {
        $grid = new GridView(
            [
                'dataProvider' => new ArrayDataProvider(
                    [
                        'allModels' => [
                            2 => ['id' => 1],
                            5 => ['id' => 2],
                        ],
                        'pagination' => false,
                        'key' => 'id',
                    ],
                ),
                'columns' => ['id'],
            ],
        );

        self::assertSame(
            <<<'HTML'
            <tbody>
            <tr data-key="1"><td>1</td></tr>
            <tr data-key="2"><td>2</td></tr>
            </tbody>
            HTML,
            $grid->renderTableBody(),
            'Rows must use the configured key and render every model.',
        );
    }
}
