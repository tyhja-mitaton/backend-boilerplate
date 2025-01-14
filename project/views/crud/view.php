<?php

use app\modules\users\models\User;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\YiiAsset;

/** @var yii\web\View $this */
/** @var app\components\ActiveRecord $model */
/** @var \app\components\CRUDController $controller */

$this->title = 'Обзор '.$this->context->words[2].' №'.$model->id;
$this->params['breadcrumbs'][] = ['label' => $this->context->words[0], 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$user = User::findOne(Yii::$app->user->id);

YiiAsset::register($this);
?>
<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <p>
                        <?php foreach ($controller->viewButtonsConfig($model) as $button) {
                            if (!isset($button['visible']) || $button['visible']) {
                                if (empty($button['roles']) || ArrayHelper::isIn($user->role, $button['roles'])) {
                                    echo Html::a($button['label'], $button['url'], $button['options']) . '&nbsp;';
                                }
                            }
                        } ?>
                    </p>
                    <?= $this->render('_view', [
                        'type' => 'viewable',
                        'model' => $model,
                    ]) ?>
                </div>
                <!--.col-md-12-->
            </div>
            <!--.row-->
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
