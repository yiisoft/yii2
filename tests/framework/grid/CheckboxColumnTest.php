<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\grid;

use Yii;
use yii\base\BaseObject;
use yii\base\InvalidConfigException;
use yii\data\ArrayDataProvider;
use yii\grid\CheckboxColumn;
use yii\grid\GridView;
use yii\helpers\FileHelper;
use yii\helpers\Html;
use yiiunit\framework\i18n\IntlTestHelper;
use yiiunit\framework\widgets\ClientScriptDispatchTestTrait;
use yiiunit\TestCase;

/**
 * @group grid
 */
class CheckboxColumnTest extends TestCase
{
    use ClientScriptDispatchTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        IntlTestHelper::resetIntlStatus();
        $this->mockApplication();
        Yii::setAlias('@webroot', '@yiiunit/runtime');
        Yii::setAlias('@web', 'http://localhost/');
        FileHelper::createDirectory(Yii::getAlias('@webroot/assets'));
        Yii::$app->assetManager->bundles['yii\web\JqueryAsset'] = false;
    }

    public function testInputName(): void
    {
        $column = new CheckboxColumn(['name' => 'selection', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="selection_all"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'selections[]', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="selections_all"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'MyForm[grid1]', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="MyForm[grid1_all]"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'MyForm[grid1][]', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="MyForm[grid1_all]"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'MyForm[grid1][key]', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="MyForm[grid1][key_all]"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'MyForm[grid1][key][]', 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('name="MyForm[grid1][key_all]"', $column->renderHeaderCell());

        $column = new CheckboxColumn(['name' => 'selection', 'grid' => $this->getGrid()]);
        $this->assertStringNotContainsString('checked', $column->renderHeaderCell());
        $this->assertStringContainsString('select-on-check-all', $column->renderHeaderCell());
    }

    public function testInputValue(): void
    {
        $column = new CheckboxColumn(['grid' => $this->getGrid()]);
        $this->assertStringContainsString('value="1"', $column->renderDataCell([], 1, 0));
        $this->assertStringContainsString('value="42"', $column->renderDataCell([], 42, 0));
        $this->assertStringContainsString('value="[1,42]"', $column->renderDataCell([], [1, 42], 0));

        $column = new CheckboxColumn(['checkboxOptions' => ['value' => 42], 'grid' => $this->getGrid()]);
        $this->assertStringNotContainsString('value="1"', $column->renderDataCell([], 1, 0));
        $this->assertStringContainsString('value="42"', $column->renderDataCell([], 1, 0));

        $column = new CheckboxColumn([
            'checkboxOptions' => fn ($model, $key, $index, $column) => [],
            'grid' => $this->getGrid(),
        ]);
        $this->assertStringContainsString('value="1"', $column->renderDataCell([], 1, 0));
        $this->assertStringContainsString('value="42"', $column->renderDataCell([], 42, 0));
        $this->assertStringContainsString('value="[1,42]"', $column->renderDataCell([], [1, 42], 0));

        $column = new CheckboxColumn([
            'checkboxOptions' => fn ($model, $key, $index, $column) => ['value' => 42],
            'grid' => $this->getGrid(),
        ]);
        $this->assertStringNotContainsString('value="1"', $column->renderDataCell([], 1, 0));
        $this->assertStringContainsString('value="42"', $column->renderDataCell([], 1, 0));

        $column = new CheckboxColumn(['checkboxOptions' => ['checked' => false], 'grid' => $this->getGrid()]);
        $this->assertStringNotContainsString('checked', $column->renderDataCell([], 1, 0));

        $column = new CheckboxColumn(['checkboxOptions' => ['checked' => true], 'grid' => $this->getGrid()]);
        $this->assertStringContainsString('checked', $column->renderDataCell([], 1, 0));
    }

    public function testThrowInvalidConfigExceptionWhenNameIsEmpty(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('The "name" property must be set.');

        new CheckboxColumn(['name' => '', 'grid' => $this->getGrid()]);
    }

    public function testNonMultipleHeaderRendersEmptyCell(): void
    {
        $column = new CheckboxColumn(['multiple' => false, 'grid' => $this->getGrid()]);

        self::assertSame(
            '<th>&nbsp;</th>',
            $column->renderHeaderCell(),
            'Header must not render the select-all checkbox.',
        );
    }

    public function testCssClass(): void
    {
        $column = new CheckboxColumn(['cssClass' => 'custom-check', 'grid' => $this->getGrid()]);

        self::assertStringContainsString(
            'class="custom-check"',
            $column->renderDataCell([], 1, 0),
            'CSS class must be added to the checkbox.',
        );
    }

    public function testContent(): void
    {
        $column = new CheckboxColumn([
            'content' => fn ($model, $key, $index, $column) => null,
            'grid' => $this->getGrid(),
        ]);
        $this->assertStringContainsString('<td></td>', $column->renderDataCell([], 1, 0));

        $column = new CheckboxColumn([
            'content' => fn ($model, $key, $index, $column) => Html::checkBox('checkBoxInput', false),
            'grid' => $this->getGrid(),
        ]);
        $this->assertStringContainsString(Html::checkBox('checkBoxInput', false), $column->renderDataCell([], 1, 0));
    }

    /**
     * @return GridView a mock gridview
     */
    protected function getGrid()
    {
        return new GridView([
            'dataProvider' => new ArrayDataProvider(['allModels' => [], 'totalCount' => 0]),
        ]);
    }

    protected function createWidgetInstance(array $config = []): BaseObject
    {
        return new CheckboxColumn(array_merge(['grid' => $this->getGrid()], $config));
    }

    /**
     * `CheckboxColumn::init()` already invokes `registerClientScript()` at the end, so the dispatch happens at
     * construction time. This method exists to satisfy the trait contract and is a no-op here.
     */
    protected function triggerClientScriptDispatch(BaseObject $widget): void
    {
    }
}
