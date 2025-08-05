<?php

use app\modules\purchase\models\UploadPurchasesForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var UploadPurchasesForm $model */

$form = ActiveForm::begin();
echo $form->field($model, 'csvFile')->fileInput();
echo Html::submitButton('Загрузить', ['class' => 'btn btn-success']);
ActiveForm::end();
