<?php

/* @var $this yii\web\View */
/* @var $model app\modules\reports\models\ReportsTemplate */
/* @var $reportForm app\modules\reports\models\ReportForm */

$this->title = 'Обновление шаблона отчета: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Шаблоны отчетов', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Обновление';
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?=$this->render('_form', [
                        'model' => $model,
                        'reportForm' => $reportForm
                    ]) ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>