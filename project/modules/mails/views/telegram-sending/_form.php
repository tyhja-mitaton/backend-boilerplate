<?php

use app\components\helpers\MyHelper;
use app\modules\mails\models\enums\MessageButtonsEnum;
use app\modules\mails\models\enums\SenderEventsEnum;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\profiles\models\Profile;
use kartik\date\DatePicker;
use kartik\datetime\DateTimePicker;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/** @var string $type [creatable, updatable] */
/** @var yii\web\View $this */
/** @var TelegramSending $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="arItem-form">
    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
    <?= $form->field($model, 'text')->textarea(['rows' => 6]) ?>
    <?= Html::checkbox('auto_sending', !empty($model->auto_sending_period), ['id' => 'auto_sending', 'disabled' => !$model->isNewRecord])
        . " Авто-рассылка"
        . $form->field($model, 'auto_sending_period')->textInput(['maxlength' => true, 'id' => 'auto_sending_period', 'disabled' => true]) ?>
    <?= $form->field($model, 'buttons')->checkboxList(MessageButtonsEnum::list())->label('Кнопки') ?>
    <?= $form->field($model, 'event')->radioList(SenderEventsEnum::list())->label('Тип события') ?>

    <div class="profiles-ids-wrapper <?= $model->isNewRecord ? 'd-none' : '' ?>">
        <?= $form->field($model, 'profile_ids')->checkboxList(ArrayHelper::map(Profile::find()->all(), 'id', function (Profile $model) {
            if (!empty($model->last_name) && !empty($model->first_name)) {
                return $model->last_name . ' ' . $model->first_name . " ({$model->telegram_id})";
            } else {
                return $model->telegram_id;
            }
        }),  [
            'item' => function ($index, $label, $name, $checked, $value) {
                return "<div class='custom-control custom-checkbox col-md-3'>
                    <input type='checkbox' id='profile_{$index}' class='custom-control-input' name='{$name}' value='{$value}' " . ($checked ? "checked" : "") . ">
                    <label class='custom-control-label' for='profile_{$index}'>{$label}</label>
                </div>";
            },
            'class' => 'row',
            'style' => 'margin-left: 0px;'
        ])->label('Профили') ?>
    </div>

    <div class="form-group">
        <?= Html::submitButton($model->isNewRecord ? 'Добавить' : 'Сохранить', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>

<?php
$senderEventCustom = SenderEventsEnum::SENDER_EVENT_CUSTOM->value;
$js = <<<JS
    $('input[type="radio"]').on('change', function() {
        if ($(this).val() === "{$senderEventCustom}") {
            $('.profiles-ids-wrapper').removeClass('d-none');
        } else {
            $('.profiles-ids-wrapper').addClass('d-none');
        }
    });

    $('#auto_sending').on('change', function() {
        if ($(this).is(':checked')) {
            $('#auto_sending_period').prop('disabled', false);
        } else {
            $('#auto_sending_period').prop('disabled', true);
        }
    });
JS;
$this->registerJs($js);