<?php

/* @var $model app\components\ActiveRecord */
/* @var $i int */

/* @var $aSearch array */

use app\components\helpers\MyHelper;
use kartik\date\DatePicker;
use kartik\datetime\DateTimePicker;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

$operators = [
    '<' => 'меньше',
    '>' => 'больше',
    '<=' => 'меньше равно',
    '>=' => 'больше равно',
    '=' => 'равно',
    '!=' => 'не равно',
    'like' => 'содержит',
    'not like' => 'не содержит',
];
$fieldData = [];
$fieldFind = false;
if (ArrayHelper::keyExists($i, $aSearch) && $aSearch[$i]['field'] !== '') {
    $fieldFind = true;
    $fieldData = $model::entityFields()[$aSearch[$i]['field']];
    $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
    $operators = $model::getOperatorsByType($fieldData['type'], $fieldData['format']);
}

?>
<div class="row" id="searchRow<?= $i ?>" style="margin-bottom: 5px;">
    <div class="col-md-3">
        <?= $model::searchFields($i, $aSearch, $model) ?>
    </div>
    <div class="col-md-3">
        <?= Html::dropDownList('ASearch[' . $i . '][operator]', ArrayHelper::keyExists($i, $aSearch) && ArrayHelper::keyExists('operator', $aSearch[$i]) ? $aSearch[$i]['operator'] : null, ArrayHelper::keyExists($i, $aSearch) ? $operators : [], ['class' => 'form-control searchCounter']) ?>
    </div>
    <div class="col-md-3">
        <?php if ($fieldFind && $fieldData['type'] === 'string' && $fieldData['format'] === 'date-time'): ?>
            <?= DateTimePicker::widget([
                'name' => 'ASearch[' . $i . '][value]',
                'type' => DateTimePicker::TYPE_INPUT,
                'value' => ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['value'] : null,
                'pluginOptions' => [
                    'autoclose' => true,
                    'format' => 'yyyy-mm-dd hh:ii:ss'
                ]
            ]) ?>
        <?php elseif ($fieldFind && $fieldData['type'] === 'string' && $fieldData['format'] === 'date'): ?>
            <?= DatePicker::widget([
                'name' => 'ASearch[' . $i . '][value]',
                'type' => DatePicker::TYPE_INPUT,
                'value' => ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['value'] : null,
                'pluginOptions' => [
                    'autoclose' => true,
                    'format' => 'yyyy-mm-dd'
                ]
            ]) ?>
        <?php elseif ($fieldFind && $fieldData['type'] === 'array' && $fieldData['format'] === 'select'): ?>
            <?php
            $items = [];
            if (!ArrayHelper::keyExists('items', $fieldData)) {
                $className = $model::class;
                $map = strtoupper($aSearch[$i]['field']) . '_MAP';
                if (is_array(constant("$className::$map"))) {
                    $items = constant("$className::$map");
                }
            } else {
                $items = $fieldData['items'];
            }
            ?>
            <?= Html::dropDownList('ASearch[' . $i . '][value]', ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['value'] : null, $items, ['class' => 'form-control']) ?>
        <?php else: ?>
            <?= Html::input('text', 'ASearch[' . $i . '][value]', ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['value'] : null, ['class' => 'form-control']) ?>
        <?php endif; ?>
    </div>
    <div class="col-md-3">
        <?= Html::dropDownList('ASearch[' . $i . '][more]', ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['more'] : null, [
            '' => '',
            'and' => 'и',
            'or' => 'или'
        ], ['class' => 'form-control aSearchAdd', 'data-add' => false]) ?>
    </div>
</div>
