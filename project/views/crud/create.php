<?php

/** @var yii\web\View $this */
/** @var app\components\ActiveRecord $model */

$this->title = 'Добавление ' . $this->context->words[2];
if (Yii::$app->request->get('iframe') !== 'yes') {
    $this->params['breadcrumbs'][] = ['label' => $this->context->words[0], 'url' => ['index']];
    $this->params['breadcrumbs'][] = $this->title;
}
?>
<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $this->render('_form', [
                        'type' => 'creatable',
                        'model' => $model,
                    ]) ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
