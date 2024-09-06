<?php

use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/* @var $this View */
/* @var $exportData array */
if (Yii::$app->getSession()->hasFlash('export')){
    $exportData = Yii::$app->getSession()->getFlash('export');
    $url = Url::to([$exportData['url']]);
    $url2 = Url::to(['export-ajax-end']);
    $json = Json::encode($exportData);
    $js = <<<JS
    $(document).ready(function () {
        var exportData = $json;
        ajaxProcess(exportData);
    });

    function ajaxProcess(exportData) {
        $.ajax({
            url: '$url', 
            method: 'post',
            data: exportData, 
            success: function (data) {
                console.log(data);
                var progress = Math.floor(data.offset / data.count * 100);
                if (progress > 100) {
                    progress = 100;
                }
                if (data.offset != 'end') {
                    $('#ajaxExportAlert .progress-bar').css('width', progress + '%');
                    $('#ajaxExportAlert .progress-bar').text(progress + '%');
                    ajaxProcess(data);
                } else {
                    $('#ajaxExportAlert .progress-bar').css('width', '100%');
                    $('#ajaxExportAlert .progress-bar').text('100%');
                    location = '{$url2}?filename=' + data.filename;
                    $('#ajaxExportAlert .close').click();
                }
            }
        });
    }
JS;
    $this->registerJs($js, View::POS_END);
}

?>
<?php if (Yii::$app->getSession()->hasFlash('export')): ?>
    <style>
        #ajaxExportAlert strong {
            font-size: 16px;
        }

        .progress {
            height: 40px;
            margin-bottom: 0;
        }

        .progress-bar {
            font-size: 24px;
            line-height: 40px;
        }
    </style>
    <script>

    </script>

    <div id="ajaxExportAlert" class="alert-info alert in">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        <div>
            <strong>Экспорт в процессе, не закрывайте страницу.</strong>
        </div>
        <br>
        <div class="progress">
            <div class="progress-bar progress-bar-warning progress-bar-striped active" role="progressbar"
                 aria-valuenow="1" aria-valuemin="0" aria-valuemax="100" style="width: 0%">
                0%
            </div>
        </div>

    </div>

<?php endif; ?>