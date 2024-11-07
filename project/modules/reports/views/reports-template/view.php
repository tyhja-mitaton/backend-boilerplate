<?php

use app\modules\reports\models\ReportForm;
use yii\helpers\Html;
use yii\helpers\VarDumper;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model app\modules\reports\models\ReportsTemplate */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Шаблоны отчетов', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <p>
                        <?= Html::a('Обновить', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
                        <?= Html::a('Сгенерировать', ['generate', 'id' => $model->id], ['class' => 'btn btn-success']) ?>
                        <?= Html::a('Удалить', ['delete', 'id' => $model->id], [
                            'class' => 'btn btn-danger',
                            'data' => [
                                'confirm' => 'Вы уверены, что хотите удалить этот шаблон отчета?',
                                'method' => 'post',
                            ],
                        ]) ?>
                    </p>
                    <?= DetailView::widget([
                        'model' => $model,
                        'attributes' => [
                            'id',
                            'name',
                            [
                                'attribute' => 'content',
                                'value' => function ($model) {
                                    $form = new ReportForm($model->content);
                                    return $form->showNotEmpty();
                                },
                                'format' => 'raw',
                            ],
                            'created_at:datetime',

                            'updated_at:datetime',
                        ],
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