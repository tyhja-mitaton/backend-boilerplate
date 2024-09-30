<?php

use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/* @var $this View */
/* @var $checkData array */
if (Yii::$app->getSession()->hasFlash('check')) {
    $checkData = Yii::$app->getSession()->getFlash('check');
    $url = Url::to([$checkData['url']]);
    $url2 = Url::to(['check-ajax-end', 'iframe' => $iframe]);
    $json = Json::encode($checkData);
    $js = <<<JS
    $(document).ready(function () {
        var checkData = $json;
        ajaxProcess(checkData);
    });

    function ajaxProcess(ajaxProcessData) {
        checkData = ajaxProcessData;
        $.ajax({
            url: '$url', 
            method: 'post',
            data: checkData, 
            success: function (data) {
                console.log(data);
                var progress = Math.floor(data.offset / data.count * 100);
                if (progress > 100) {
                    progress = 100;
                }
                if (data.offset != 'end') {
                    $('#ajaxCheckAlert .progress-bar').css('width', progress + '%');
                    $('#ajaxCheckAlert .progress-bar').text(progress + '%');
                    ajaxProcess(data);
                } else {
                    $('#ajaxCheckAlert .progress-bar').css('width', '100%');
                    $('#ajaxCheckAlert .progress-bar').text('100%');
                    location = '{$url2}';
                    $('#ajaxCheckAlert .close').click();
                }
            },
            error: function (){
                ajaxProcess(checkData);
            }
        });
    }
JS;
    $this->registerJs($js, View::POS_END);
}

$this->title = 'Проверка продуктов на паттерны';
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
                    <?php if (Yii::$app->getSession()->hasFlash('check')): ?>
                        <style>
                            #ajaxCheckAlert strong {
                                font-size: 16px;
                                color: #000;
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

                        <div id="ajaxCheckAlert" class="alert-info alert in">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                            <div>
                                <strong>Проверка в процессе, не закрывайте страницу.</strong>
                            </div>
                            <br>
                            <div class="progress">
                                <div class="progress-bar progress-bar-warning progress-bar-striped active"
                                     role="progressbar"
                                     aria-valuenow="1" aria-valuemin="0" aria-valuemax="100" style="width: 0%">
                                    0%
                                </div>
                            </div>

                        </div>

                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!--.card-body-->
    </div>
    <!--.card-->
</div>

