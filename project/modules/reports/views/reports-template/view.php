<?php

use app\modules\reports\models\ReportService;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var $this yii\web\View */
/** @var $model app\modules\reports\models\ReportsTemplate */
/** @var $dataProvider \yii\data\ArrayDataProvider */
/** @var $check bool */


$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Шаблоны отчетов', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$service = new ReportService();
$js = <<<JS
    let autoCheck = {$check};
    let fileId = false;
    let generateFile = false;
    let fileName = '{$model->name}.csv';
    
    function ajaxProcess() {
        $.ajax({
            url: '/reports/reports-template/check',
            method: 'get',
            data: { id: {$model->id} },
            success: function (data) {
                let message = document.getElementById('process');
                message.innerHTML = data.message;
                if (data.status === 'completed') {
                    let reload = $('#reload')
                    reload.show();
                    autoCheck = 0; 
                } else if (data.status === 'error') {
                    autoCheck = 0; 
                } else {
                    if (autoCheck > 0) {
                        setTimeout(ajaxProcess, 5000);
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('Ошибка при выполнении запроса:', error);
                if (autoCheck > 0) {
                    setTimeout(ajaxProcess, 5000);
                }
            }
        });
    }
    
    function startCreateFile() {
        let temlateID = {$model->id};
        if (fileId === false) {
            $.ajax({
                url: '/reports/reports-template/generate-file',
                method: 'get',
                data: { id: temlateID },
                success: function (data) {
                    fileId = data.fileId;
                    let message = data.message;
                    if (fileId !== false) {
                        generateFile = true;
                        fileName = data.fileName;
                        $('#file-process').html(message);
                        $('#file-process').show();
                        startDownload();
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Ошибка при выполнении запроса:', error);
                }
            });
        } else {
            startDownload();
        }
    }
    function downloadFile() {
        if (fileId === false) {
            return false;
        }
        $.ajax({
            url: '/reports/reports-template/download-file',
            method: 'get',
            data: { id: fileId },
            xhrFields: {
                responseType: 'blob'
            },
            success: function (data) {
                let link = document.createElement('a');
                link.href = URL.createObjectURL(data);
                link.download = fileName;
                link.click();
            },
            error: function (xhr, status, error) {
                console.error('Ошибка при выполнении скачивании файла:', error);
            }
        });
    }
        
    function startDownload() {
        $.ajax({
            url: '/reports/reports-template/check-file',
            method: 'get',
            data: { id: fileId },
            success: function (data) {
                let message = $('#file-process');
                message.html(data.message);
                if (data.status === 'done') {
                    generateFile = false;
                    message.hide();
                    downloadFile();
                    fileId = false;
                } else if (data.status === 'error') {
                    let message = document.getElementById('process');
                    message.innerHTML = 'Произошла ошибка при создании файла.';
                    generateFile = false;
                    fileId = false;
                } else {
                    if (generateFile) {
                        setTimeout(startDownload, 5000);
                    }
                }
            },
            error: function (xhr, status, error) {
                console.error('Ошибка при выполнении запроса:', error);
                if (generateFile) {
                    setTimeout(startDownload, 5000);
                }
            }
        });
    }
    
    
    if (autoCheck > 0) {
        ajaxProcess();
    }
    $('#downloadFile').on('click', startCreateFile);
    
    setTimeout(function () {
        $('.scroll_div1').width($('#crud-grid table').width());
    }, 1000);
    
    $(".scroll_wrapper1").scroll(function () {
        $(".scroll_wrapper2").scrollLeft($(".scroll_wrapper1").scrollLeft());
    });
    
    $(".scroll_wrapper2").scroll(function () {
        $(".scroll_wrapper1").scrollLeft($(".scroll_wrapper2").scrollLeft());
    });
JS;

$this->registerJs($js);

$css = <<<CSS
    .table th {
         padding: 0.75rem !important;
    }
    .table td {
         padding: 0 !important;
    }
    .scroll_wrapper1, .scroll_wrapper2 {
        overflow-x: scroll;
        overflow-y: hidden;
    }

    .scroll_div1, .scroll_wrapper1 {
        height: 20px;
    }

    .grid-view {
        overflow: unset !important;
    }
CSS;
$this->registerCss($css);

?>
<div class="row">
    <p>
        <?= Html::button('Скачать файл', ['class' => 'btn btn-primary', 'id' => 'downloadFile']) ?>
        <?= Html::a('Обновить данные', ['generate', 'id' => $model->id], ['class' => 'btn btn-success']) ?>
        <?= Html::a('Очистить и пересчитать данные', ['generate', 'id' => $model->id, 'rewrite' => 1], ['class' => 'btn btn-warning']) ?>
        <?= Html::a('Перезагрузить страницу', ['view', 'id' => $model->id], ['id' => 'reload', 'class' => 'btn btn-info', 'style' => 'display: none']) ?>
    </p>
</div>
<?php if ($check): ?>
    <div class="row">
        <p id="process" class="message">
            Идет процесс обновления данных...
        </p>
    </div>
<?php endif; ?>
<div class="row">
    <p id="file-process" class="message" style="display: none;">
    </p>
</div>

<div class="scroll-container">
    <!-- Верхний скролл -->
    <div class="scroll-top">
        <div class="scroll-top-inner"></div>
    </div>
    <div class="scroll-content">
        <div class="scroll-content-inner">
            <div class="scroll_wrapper1">
                <div class="scroll_div1">
                </div>
            </div>
            <div class="scroll_wrapper2">
                <div class="scroll_div2">
                    <?php try {
                        $service = new ReportService();
                        echo GridView::widget([
                            'id' => 'crud-grid',
                            'filterModel' => false,
                            'dataProvider' => new ArrayDataProvider(['allModels' => $service->getArrayRows($model->id), 'pagination' => false]),
                            'columns' => $service->getColumns($model->id),
                        ]);
                    } catch (Throwable $e) {
                        Yii::error($e);
                        echo "Ошибка: " . $e->getMessage();
                    } ?>
                </div>
            </div>
        </div>
    </div>
</div>