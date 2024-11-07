<?php

use app\modules\prizes\models\Prize;
use app\modules\receipts\models\ReceiptPattern;
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\reports\models\ReportsTemplate */
/* @var $form yii\bootstrap4\ActiveForm */
/* @var $reportForm app\modules\reports\models\ReportForm */

?>

<div class="reports-template-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

    <h3>УЧАСТНИКИ</h3>
    <?= $form->field($reportForm, 'total_unique_participants_1_receipt')->checkbox() ?>
    <?= $form->field($reportForm, 'total_unique_participants')->checkbox() ?>
    <?= $form->field($reportForm, 'participants_by_region')->checkbox() ?>
    <?= $form->field($reportForm, 'receipt_by_region')->checkbox() ?>
    <?= $form->field($reportForm, 'registered_via_bot')->checkbox() ?>
    <?= $form->field($reportForm, 'registered_via_website')->checkbox() ?>
    <?= $form->field($reportForm, 'number_participants_registered_receipt')->textInput(['placeholder' => '1,3,6']) ?>

    <h3>ЧЕКИ И ПРОДУКТЫ</h3>
    <?= $form->field($reportForm, 'total_receipts')->checkbox() ?>
    <?= $form->field($reportForm, 'total_receipts_approved')->checkbox() ?>
    <?= $form->field($reportForm, 'total_receipts_rejected')->checkbox() ?>
    <?= $form->field($reportForm, 'number_products_in_receipts')->textInput(['placeholder' => '1,3,6']) ?>
    <?= $form->field($reportForm, 'reason_rejecting_check')->dropDownList(
        $reportForm->getRejectsList(),
        ['multiple' => true]
    ) ?>
    <?= $form->field($reportForm, 'split_by_products')->dropDownList(
        ReceiptPattern::GROUP_MAP,
        ['multiple' => true]
    ) ?>

    <h3>ТЕСТ-ИГРА</h3>
    <?= $form->field($reportForm, 'total_played_game')->checkbox() ?>
    <?= $form->field($reportForm, 'total_answered_correctly')->checkbox() ?>


    <h3>ПРИЗЫ</h3>
    <?= $form->field($reportForm, 'prizes_given_award')->dropDownList(
        Prize::TYPE_MAP,
        ['multiple' => true]
    ) ?>

    <h3>ГЕО</h3>
    <?= $form->field($reportForm, 'split_geo_top_10')->checkbox() ?>



    <div class="form-group">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
