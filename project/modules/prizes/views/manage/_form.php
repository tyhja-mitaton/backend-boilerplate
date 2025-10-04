<?php

use kartik\select2\Select2;
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Url;
use yii\web\JsExpression;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap4\ActiveForm */
/* @var $addPrizeForm \app\modules\prizes\models\AddPrizeForm */
/* @var $prizeList array */
?>

<div class="winneer-template-form">
    <?php $form = ActiveForm::begin(['layout' => ActiveForm::LAYOUT_HORIZONTAL]); ?>
    <?= $form->errorSummary($addPrizeForm) ?>
    <div class="row">
        <div class="col-md-12">
            <?= $form->field($addPrizeForm, 'receipts')->widget(Select2::class, [
                'options' => ['multiple' => true, 'placeholder' => 'Выберите чеки...'],
                'theme' => Select2::THEME_DEFAULT,
                'pluginOptions' => [
                    'allowClear' => true,
                    'minimumInputLength' => 3,
                    'language' => [
                        'errorLoading' => new JsExpression("function () { return 'Поиск...'; }"),
                    ],
                    'ajax' => [
                        'url' => Url::toRoute(['/receipts/manage/receipt-list']),
                        'dataType' => 'json',
                        'data' => new JsExpression('function(params) { return {q:params.term}; }')
                    ],
                    'escapeMarkup' => new JsExpression('function (markup) { return markup; }'),
                    'templateResult' => new JsExpression('function(profile) { return profile.text; }'),
                    'templateSelection' => new JsExpression('function (profile) { return profile.text; }'),
                ],
            ])->hint("Искать можно по email, telegram ID или ID чека"); ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <?= $form->field($addPrizeForm, 'prize')->dropdownList($prizeList) ?>
        </div>
    </div>

    <div class="form-group">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>