<?php

use app\components\helpers\MyHelper;
use kartik\date\DatePicker;
use kartik\datetime\DateTimePicker;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/** @var string $type [creatable, updatable] */
/** @var yii\web\View $this */
/** @var app\components\ActiveRecord $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="arItem-form">

    <?php $form = ActiveForm::begin(); ?>
    <?php
    /* @var $className app\components\ActiveRecord */
    $className = $model::class;
    foreach ($className::entityFields() as $field => $fieldData) {
        //if creatable or updatable
        if (!ArrayHelper::keyExists($type, $fieldData) || $fieldData[$type] === true) {
            $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
            //
            if ($fieldData['type'] === 'string' && $fieldData['format'] === 'other') {
                echo $form->field($model, $field)->textInput(['maxlength' => true]);
            } //stringarea
            elseif ($fieldData['type'] === 'string' && $fieldData['format'] === 'area') {
                echo $form->field($model, $field)->textarea();
            } elseif ($fieldData['type'] === 'string' && $fieldData['format'] === 'date') {
                try {
                    echo $form->field($model, $field)->widget(DatePicker::class, [
                        'options' => ['placeholder' => ''],
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'yyyy-mm-dd'
                        ]
                    ]);
                } catch (Exception $e) {
                    echo "errorDateField";
                }
            } elseif ($fieldData['type'] === 'string' && $fieldData['format'] === 'date-time') {
                try {
                    echo $form->field($model, $field)->widget(DateTimePicker::class, [
                        'options' => ['placeholder' => ''],
                        'pluginOptions' => [
                            'keepOpen' => true,
                            'format' => 'yyyy-mm-dd hh:ii:ss'
                        ]
                    ]);
                } catch (Exception $e) {
                    echo "errorDateTimeField";
                }
            }
            elseif ($fieldData['type'] === 'string' && $fieldData['format'] === 'file') {
                echo $form->field($model, $field)->fileInput();
            } //relations
            elseif ($fieldData['format'] === 'relation') {
                $relClassName = $fieldData['relationData']['className'];
                $items = ArrayHelper::map($relClassName::find()->select([$fieldData['relationData']['field'], $fieldData['relationData']['fieldOption']])->all(), $fieldData['relationData']['field'], $fieldData['relationData']['fieldOption']);
                echo $form->field($model, $field)->dropDownList($items, ['maxlength' => true]);
            } //string
            elseif ($fieldData['type'] === 'string') {
                echo $form->field($model, $field)->textInput(['maxlength' => true]);
            }//integer
            elseif ($fieldData['type'] === 'integer') {
                echo $form->field($model, $field)->textInput(['maxlength' => true, 'type' => 'number']);
            } //dropDownList
            elseif ($fieldData['type'] === 'array' && $fieldData['format'] === 'select') {
                $items = ['' => ''];
                if (!ArrayHelper::keyExists('items', $fieldData)) {
                    $map = strtoupper($field) . '_MAP';
                    if (is_array(constant("$className::$map"))) {
                        $items += constant("$className::$map");
                    }
                } else {
                    $items += $fieldData['items'];
                }
                echo $form->field($model, $field)->dropDownList($items, ['maxlength' => true]);
            }
        }
    }
    ?>
    <div class="form-group">
        <?= Html::submitButton($model->isNewRecord ? 'Добавить' : 'Сохранить', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
