<?php

use app\modules\prizes\models\Prize;
use app\modules\receipts\models\ReceiptPattern;
use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\reports\models\ReportsTemplate */
/* @var $form yii\bootstrap4\ActiveForm */
/* @var $reportForm app\modules\reports\models\ReportForm */

?>

<div class="reports-template-form">

    <?php $form = ActiveForm::begin(); ?>
    <?= $form->errorSummary($reportForm) ?>

    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>
    <?= $form->field($model, 'auto_updated')->checkbox()->hint('Автоматически обновлять данные отчета после завершения дня') ?>

    <h3>УЧАСТНИКИ</h3>
    <?= $form->field($reportForm, 'total_unique_participants_1_receipt')->checkbox() ?>
    <?= $form->field($reportForm, 'total_unique_participants')->checkbox() ?>
    <?= $form->field($reportForm, 'participants_by_region')->checkbox() ?>
    <?= $form->field($reportForm, 'receipt_by_region')->checkbox() ?>
    <?= $form->field($reportForm, 'registered_via_bot')->checkbox() ?>
    <?= $form->field($reportForm, 'registered_via_website')->checkbox() ?>
    <?= $form->field($reportForm, 'number_participants_registered_receipt')->textInput(['placeholder' => '>3,<=10,5'])
        ->hint('Введите числа, разделенные запятыми, с опциональными операторами >, <, >=, <= перед числами (например, 1,>3,<=10,5)') ?>

    <h3>ЧЕКИ И ПРОДУКТЫ</h3>
    <?= $form->field($reportForm, 'total_receipts')->checkbox() ?>
    <?= $form->field($reportForm, 'total_receipts_approved')->checkbox() ?>
    <?= $form->field($reportForm, 'total_receipts_rejected')->checkbox() ?>
    <?= $form->field($reportForm, 'number_products_in_receipts')->textInput(['placeholder' => '1,3,6'])
        ->hint('Введите числа, разделенные запятыми (например, 1,3,6)') ?>
    <?= $form->field($reportForm, 'reason_rejecting_check')->checkboxList(
        $reportForm->getRejectsList(),//TODO заменить на константы из модели Receipt
        ['multiple' => true]
    ) ?>
    <?= $form->field($reportForm, 'split_by_products')->checkboxList(
        ReceiptPattern::GROUP_MAP,
        ['multiple' => true]
    ) ?>

    <h3>ТЕСТ-ИГРА</h3>
    <?= $form->field($reportForm, 'total_played_game')->checkbox() ?>
    <?= $form->field($reportForm, 'total_answered_correctly')->checkbox() ?>


    <h3>ПРИЗЫ</h3>
    <?= $form->field($reportForm, 'prizes_given_award')->checkboxList(
        Prize::TYPE_MAP,
        ['multiple' => true]
    ) ?>

    <h3>ГЕО</h3>
    <?= $form->field($reportForm, 'split_geo_top_10')->checkbox() ?>


    <div class="periods-section">
        <label>Периоды</label>
        <button type="button" class="add-period btn btn-success btn-sm">Добавить период</button>
        <div class="periods-container">
            <!-- Контейнер для динамических недель -->
            <?= $form->field($reportForm, 'periods', ['enableLabel' => false, 'enableError' => false])->hiddenInput(['value' => '']); ?>
            <?php foreach ($reportForm->periods as $index => $period): ?>
                <div id="<?= $index ?>" class="period-row col-md-6 d-flex align-items-center mb-2">
                    <?= Html::input('text', "ReportForm[periods][$index][name]", $period['name'], ['class' => 'form-control me-2', 'placeholder' => 'Название']) ?>
                    <?= Html::input('date', "ReportForm[periods][$index][start]", $period['start'], ['class' => 'form-control me-2', 'placeholder' => 'Начало']) ?>
                    <?= Html::input('date', "ReportForm[periods][$index][end]", $period['end'], ['class' => 'form-control me-2', 'placeholder' => 'Конец']) ?>
                    <button type="button" class="remove-row btn btn-danger btn-sm">Удалить</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <hr>


    <div class="form-group">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php
$js = <<<JS

function getNextIndex(container) {
        // Получаем текущий максимальный индекс из атрибутов существующих элементов
        let maxIndex = -1;
        container.find('input').each(function () {
            const name = $(this).attr('name');
            const match = name.match(/\[(\d+)\]/); // Находим индекс в формате [1], [2] и т.д.
            if (match && match[1]) {
                maxIndex = Math.max(maxIndex, parseInt(match[1], 10));
            }
        });
        return maxIndex + 1; // Новый индекс
}

function createPeriodRow(index) {
        return '<div class="period-row col-md-6 d-flex align-items-center mb-2">' +
            '<input type="text" name="ReportForm[periods][' + index + '][name]" class="form-control me-2" placeholder="Название">' +
            '<input type="date" name="ReportForm[periods][' + index + '][start]" class="form-control me-2" placeholder="Начало">' +
            '<input type="date" name="ReportForm[periods][' + index + '][end]" class="form-control me-2" placeholder="Конец">' +
            '<button type="button" class="remove-row btn btn-danger btn-sm">Удалить</button></div>';
    }

// Добавление недели
    $('.add-period').on('click', function () {
        const container = $('.periods-container');
        const index = getNextIndex(container);
        container.append(createPeriodRow(index));
    });

$(document).on('click', '.remove-row', function() {
    $(this).closest('div').remove();
});
JS;

$this->registerJs($js);
?>