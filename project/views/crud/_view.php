<?php
/** @var string $type [viewable] */
/** @var yii\web\View $this */

/** @var app\components\ActiveRecord $model */

use app\components\helpers\GridViewColumns;
use yii\widgets\DetailView;
use yii\widgets\Pjax;

$attributes = GridViewColumns::modelColumns([], $model, $model::class, $type);
$className = $model::class;
try {
    Pjax::begin([
        'id' => 'detail-pjax',
        'timeout' => 50000,
        'options' => [
            'class' => 'pjax-detailview',
        ],
    ]);

    echo DetailView::widget([
        'model' => $model,
        'attributes' => $attributes
    ]);
    Pjax::end();
} catch (Throwable $e) {
    Yii::error($e);
    echo "errorList";
}
