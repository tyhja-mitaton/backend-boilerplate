<?php

use app\modules\mails\models\SenderForm;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/* @var $this View */
/* @var $model SenderForm */

$this->title = 'Отправить письмо';
$this->params['breadcrumbs'][] = ['label' => $this->context->words[0], 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="arItem-form">
                        <?php $form = ActiveForm::begin(); ?>
                        <?= $form->field($model, 'email')->textInput(['required' => 'required']) ?>
                        <?= $form->field($model, 'project_key')->textInput(['required' => 'required']) ?>
                        <?= $form->field($model, 'template')->textInput(['required' => 'required']) ?>
                        <?= $form->field($model, 'file')->fileInput() ?>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <?= $form->field($model, 'param' . $i)->textInput([]) ?>
                                </div>
                                <div class="col-md-6">
                                    <?= $form->field($model, 'value' . $i)->textInput([]) ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                        <div class="form-group">
                            <?= Html::submitButton('Отправить', ['class' => 'btn btn-success']) ?>
                        </div>
                        <?php ActiveForm::end(); ?>
                    </div>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
