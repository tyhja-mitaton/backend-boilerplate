<?php
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap4\ActiveForm */
/* @var $addPrizeForm \app\modules\prizes\models\AddPrizeForm */
/* @var $receiptList array */
/* @var $purchaseList array */
/* @var $prizeList array */
?>

<div class="winneer-template-form">
    <?php $form = ActiveForm::begin(); ?>
    <?= $form->errorSummary($addPrizeForm) ?>
    <?= $form->field($addPrizeForm, 'receipt')->dropdownList($receiptList, ['prompt' => '']) ?>
    <?= $form->field($addPrizeForm, 'purchase')->dropdownList($purchaseList, ['prompt' => '']) ?>
    <?= $form->field($addPrizeForm, 'prize')->dropdownList($prizeList) ?>

    <div class="form-group">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php

$this->registerJs(<<<JS
    $('#addprizeform-receipt').on('change', function() {
        $('#addprizeform-purchase').val('');
    });

    $('#addprizeform-purchase').on('change', function() {
        $('#addprizeform-receipt').val('');
    });
JS
);