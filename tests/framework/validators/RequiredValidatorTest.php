<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\framework\validators;

use Yii;
use yii\validators\RequiredValidator;
use yii\validators\Validator;
use yiiunit\data\validators\models\FakedValidationModel;
use yiiunit\framework\validators\stubs\ModelForReqValidator;
use yiiunit\TestCase;

/**
 * @group validators
 */
class RequiredValidatorTest extends TestCase
{
    use ClientScriptDispatchTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApplication();
    }

    protected function createValidatorInstance(array $config = []): Validator
    {
        return new RequiredValidator($config);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->destroyApplication();
    }

    public function testValidateValueWithDefaults(): void
    {
        $val = new RequiredValidator();
        $this->assertFalse($val->validate(null));
        $this->assertFalse($val->validate([]));
        $this->assertTrue($val->validate('not empty'));
        $this->assertTrue($val->validate(['with', 'elements']));
    }

    public function testValidateValueWithValue(): void
    {
        $val = new RequiredValidator(['requiredValue' => 55]);
        $this->assertTrue($val->validate(55));
        $this->assertTrue($val->validate('55'));
        $this->assertFalse($val->validate('should fail'));
        $this->assertTrue($val->validate(true));
        $val->strict = true;
        $this->assertTrue($val->validate(55));
        $this->assertFalse($val->validate('55'));
        $this->assertFalse($val->validate('0x37'));
        $this->assertFalse($val->validate('should fail'));
        $this->assertFalse($val->validate(true));
    }

    public function testValidateAttribute(): void
    {
        // empty req-value
        $val = new RequiredValidator();
        $m = FakedValidationModel::createWithAttributes(['attr_val' => null]);
        $val->validateAttribute($m, 'attr_val');
        $this->assertTrue($m->hasErrors('attr_val'));
        $this->assertNotFalse(stripos((string) current($m->getErrors('attr_val')), 'blank'));
        $val = new RequiredValidator(['requiredValue' => 55]);
        $m = FakedValidationModel::createWithAttributes(['attr_val' => 56]);
        $val->validateAttribute($m, 'attr_val');
        $this->assertTrue($m->hasErrors('attr_val'));
        $this->assertNotFalse(stripos((string) current($m->getErrors('attr_val')), 'must be'));
        $val = new RequiredValidator(['requiredValue' => 55]);
        $m = FakedValidationModel::createWithAttributes(['attr_val' => 55]);
        $val->validateAttribute($m, 'attr_val');
        $this->assertFalse($m->hasErrors('attr_val'));
    }

    public function testValidateStrictWithNull(): void
    {
        $val = new RequiredValidator(['strict' => true]);
        $this->assertFalse($val->validate(null));
        $this->assertTrue($val->validate(''));
        $this->assertTrue($val->validate(0));
        $this->assertTrue($val->validate(false));
    }

    public function testValidateWhitespaceOnly(): void
    {
        $val = new RequiredValidator();
        $this->assertFalse($val->validate('   '));
        $this->assertFalse($val->validate("\t"));
        $this->assertFalse($val->validate("\n"));
        $this->assertFalse($val->validate(" \t\n "));
    }

    public function testValidateEdgeValues(): void
    {
        $val = new RequiredValidator();
        $this->assertTrue($val->validate(0));
        $this->assertTrue($val->validate('0'));
        $this->assertTrue($val->validate(false));
        $this->assertTrue($val->validate(0.0));
    }

    public function testDefaultMessageWithoutRequiredValue(): void
    {
        $val = new RequiredValidator();
        $this->assertStringContainsString('blank', $val->message);
    }

    public function testDefaultMessageWithRequiredValue(): void
    {
        $val = new RequiredValidator(['requiredValue' => 'yes']);
        $this->assertStringContainsString('must be', $val->message);
    }

    public function testSkipOnEmptyDefaultIsFalse(): void
    {
        $val = new RequiredValidator();
        $this->assertFalse($val->skipOnEmpty);
    }

    public function testValidateAttributeWithWhitespace(): void
    {
        $val = new RequiredValidator();
        $m = FakedValidationModel::createWithAttributes(['attr_val' => '   ']);
        $val->validateAttribute($m, 'attr_val');
        $this->assertTrue($m->hasErrors('attr_val'));
    }

    public function testErrorMessageContainsRequiredValue(): void
    {
        $val = new RequiredValidator(['requiredValue' => 'agree']);
        $m = FakedValidationModel::createWithAttributes(['attr_val' => 'disagree']);
        $val->validateAttribute($m, 'attr_val');
        $this->assertTrue($m->hasErrors('attr_val'));
        $errors = $m->getErrors('attr_val');
        $this->assertStringContainsString('agree', $errors[0]);
    }

    public function testErrorMessageWithoutRequiredValueShowsBlank(): void
    {
        $val = new RequiredValidator();
        $m = FakedValidationModel::createWithAttributes(['attr_val' => null]);
        $val->validateAttribute($m, 'attr_val');
        $this->assertTrue($m->hasErrors('attr_val'));
        $errors = $m->getErrors('attr_val');
        $this->assertStringContainsString('blank', $errors[0]);
        $this->assertStringNotContainsString('{requiredValue}', $errors[0]);
    }

    public function testKoreanRequiredValueMessage(): void
    {
        Yii::$app->language = 'ko';

        $model = new ModelForReqValidator();
        $model->attr = 'bad';
        $validator = new RequiredValidator(['requiredValue' => 'yes']);

        $validator->validateAttribute($model, 'attr');

        self::assertSame(
            '<b>Attr</b>는 "yes"이어야 합니다.',
            $model->getFirstError('attr'),
            'Translated message must contain the required value.',
        );
    }
}
