<?php

use app\modules\prizes\models\Prize;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\subparagraphs\AbstractSubParagraph;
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
    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === AbstractSubParagraph::TYPE_GROUP_FORM_PARTICIPANTS) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>
    <h3>ЧЕКИ И ПРОДУКТЫ</h3>
    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === AbstractSubParagraph::TYPE_GROUP_FORM_RECEIPTS_PRODUCTS) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>

    <h3>ТЕСТ-ИГРА</h3>
    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === AbstractSubParagraph::TYPE_GROUP_FORM_TEST_GAME) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>


    <h3>ПРИЗЫ</h3>
    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === AbstractSubParagraph::TYPE_GROUP_FORM_PRIZES) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>

    <h3>ГЕО</h3>
    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === AbstractSubParagraph::TYPE_GROUP_FORM_GEO) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>

    <?php
        foreach (ReportsTemplate::SUBPARAGRAPHS as $subparagraph) {/** @var AbstractSubParagraph $subparagraph */
            if ($subparagraph::$GROUP_ATTRIBUTE_IN_FORM === null) {
                echo $subparagraph::getFieldForm($form, $reportForm);
            }
        }
    ?>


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