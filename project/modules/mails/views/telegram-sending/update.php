<?php

/** @var yii\web\View $this */
/** @var app\components\ActiveRecord $model */

$this->title = 'Изменение ' . $this->context->words[2] . ' №' . $model->id;
if (Yii::$app->request->get('iframe') !== 'yes') {
    $this->params['breadcrumbs'][] = ['label' => $this->context->words[0], 'url' => ['index']];
    $this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
    $this->params['breadcrumbs'][] = 'Изменение';
}
?>
<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $this->render('_form', [
                        'type' => 'updatable',
                        'model' => $model,
                    ]) ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
