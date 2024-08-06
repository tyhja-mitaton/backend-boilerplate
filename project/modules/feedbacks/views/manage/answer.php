<?php

use app\modules\feedbacks\models\Feedback;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/* @var $this View */
/* @var $model Feedback */

$this->title = 'Ответ на ' . $this->context->words[2];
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
                        <?php
                        echo $form->field($model, 'answer')->textarea(['required' => 'required']);
                        ?>
                        <div class="form-group">
                            <?= Html::submitButton('Ответить', ['class' => 'btn btn-success']) ?>
                        </div>
                        <?php ActiveForm::end(); ?>
                    </div>
                </div>
                <div class="col-md-12">
                    <?= $this->render('//crud/_view', ['type' => 'viewable', 'model' => $model]) ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
