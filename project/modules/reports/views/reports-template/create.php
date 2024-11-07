<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\reports\models\ReportsTemplate */
/* @var $reportForm app\modules\reports\models\ReportForm */

$this->title = 'Создание шаблона отчета';
$this->params['breadcrumbs'][] = ['label' => 'Шаблоны отчетов', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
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