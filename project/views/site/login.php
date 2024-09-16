<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */

/** @var app\models\LoginForm $model */

/** @var bool $send */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

?>
<div class="card">
    <div class="card-body login-card-body">
        <p class="login-box-msg"><?= $send ? 'Введите код с письма' : 'Введите Email и пароль' ?></p>

        <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>
        <?= !$send ?
            $form->field($model, 'username', [
                'options' => ['class' => 'form-group has-feedback'],
                'inputTemplate' => '{input}<div class="input-group-append"><div class="input-group-text"><span class="fas fa-envelope"></span></div></div>',
                'template' => '{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group mb-3']
            ])->textInput(['maxlength' => true])->label(false)
                ->textInput(['placeholder' => $model->getAttributeLabel('username')]) :
            $form->field($model, 'username', [
                'inputOptions' => [
                    'autofocus' => 'autofocus',
                    'required' => 'required',
                    'value' => $model->username,
                ],
            ])->hiddenInput(['maxlength' => true])->label(false) ?>

        <?= $send ? "<label class=\"control-label\" for=\"user-login\">Email: {$model->username}</label><br/>" : "" ?>
        <?php
        if ($send) {
            echo $form->field($model, 'code', [
                'options' => ['class' => 'form-group has-feedback'],
                'inputTemplate' => '{input}<div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>',
                'template' => '{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group mb-3'],
                'inputOptions' => [
                    'required' => 'required',
                    'placeHolder' => 'Введите код',
                ],
            ])->textInput(['maxlength' => true])->label(false);
            echo $form->field($model, 'password', [])->hiddenInput(['maxlength' => true])->label(false);
        } else {
            echo $form->field($model, 'password', [
                'options' => ['class' => 'form-group has-feedback'],
                'inputTemplate' => '{input}<div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>',
                'template' => '{beginWrapper}{input}{error}{endWrapper}',
                'wrapperOptions' => ['class' => 'input-group mb-3']
            ])->passwordInput(['maxlength' => true])->label(false)
                ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]);
        }
        ?>
        <div class="col-12">
            <?= $form->field($model, 'rememberMe')->checkbox([
                'template' => '<div class="icheck-primary">{input}{label}</div>',
                'labelOptions' => [
                    'class' => ''
                ],
                'uncheck' => null
            ]) ?>
        </div>

        <?= Html::submitButton($send ? 'Войти' : 'Отправить код', [
            'class' => 'btn btn-primary btn-lg btn-block',
        ]) ?>

        <?php ActiveForm::end(); ?>

    </div>
    <!-- /.login-card-body -->
</div>