<?php
/* @var $this yii\web\View */
/* @var $addPrizeForm \app\modules\prizes\models\AddPrizeForm */
/* @var $prizeList array */

$this->title = 'Добавить победителя';
$this->params['breadcrumbs'][] = ['label' => 'Призы', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?=$this->render('_form', [
                        'addPrizeForm' => $addPrizeForm,
                        'prizeList' => $prizeList
                    ]) ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>
