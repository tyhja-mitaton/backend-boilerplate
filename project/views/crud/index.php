<?php

use yii\bootstrap4\LinkPager;
use app\components\helpers\GridViewColumns;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\widgets\Pjax;

/** @var app\components\CRUDController $controller */
/** @var yii\web\View $this */
/** @var string $type */
/** @var bool $exportable */
/** @var bool $creatable */
/** @var app\components\ActiveRecord $model */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = $this->context->words[0];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<iframe class="cr_up_iframe" src=""></iframe>
<div class="cr_up_iframe_btn">
    <span class="btn btn-primary">Закрыть</span>
</div>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="overlay-wrapper" id="crud_overlay" style="display: none">
                    <div style="flex-direction: column" class="overlay"><i class="fas fa-3x fa-sync-alt fa-spin"></i>
                        <div class="text-bold pt-2">Загрузка...</div>
                    </div>
                </div>
                <div class="card-body">
                    <?= $this->render('_export') ?>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <?= $creatable ? Html::a('Добавить', ['create'], ['class' => 'btn btn-success']) : '' ?>
                            <?= $exportable ? Html::a('Экспорт', ['export-ajax-prepare'], ['class' => 'btn btn-primary']) : '' ?>
                            <?php
                            foreach ($controller->topButtons as $name => $url) {
                                echo Html::a($name, [$url], ['class' => 'btn btn-default']);
                            }
                            ?>
                            <div class="btn-group pull-right">
                                <button type="button" class="btn btn-default dropdown-toggle gridviewPaginations"
                                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Пагинация <span
                                            id="pagination_count"><?= (isset($_COOKIE['pagination_' . $model->tableName()])) ? (int)$_COOKIE['pagination_' . $model->tableName()] : 20 ?></span>
                                    <span class="caret"></span>
                                </button>
                                <ul class="dropdown-menu" data-toggle="dropdown" role="button" v-model="selected"
                                    aria-haspopup="true" aria-expanded="false" data-id="<?= $model->tableName() ?>">
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="5">5</a></li>
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="10">10</a></li>
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="20">20</a></li>
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="50">50</a></li>
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="100">100</a>
                                    </li>
                                    <li><a href="#" class="dropdown-item gridviewPagination" data-size="300">300</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <?= Html::beginForm('', 'get') ?>
                            <div class="row">
                                <div class="col-md-12">
                                    <h4 class="text-center">Расширенный поиск</h4>
                                </div>
                            </div>
                            <?php
                            $url = Url::to(['add-search-row']);
                            $aSearch = Yii::$app->request->get('ASearch');
                            $aSearchCount = is_array($aSearch) ? count($aSearch) : 1;
                            ?>
                            <?php for ($i = 1; $i <= $aSearchCount; $i++): ?>
                                <?= $this->render('_searchRow', ['model' => $model, 'i' => $i, 'aSearch' => $aSearch]) ?>
                            <?php endfor; ?>
                            <div id="searchRows">

                            </div>
                            <div class="row">
                                <div class="col-md-4"></div>
                                <div class="col-md-4">
                                    <?= Html::submitButton('Применить', ['class' => 'btn btn-primary btn-block']) ?>
                                </div>
                                <div class="col-md-4"></div>
                            </div>
                            <?= Html::endForm(); ?>
                        </div>
                    </div>
                    <style>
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

                        .cr_up_iframe_btn {
                            position: fixed;
                            bottom: 0;
                            right: 0;
                            width: 50%;
                            z-index: 1111111;
                            padding: 10px;
                            background-color: #f3f6f9;
                            display: none;
                            border-left: 1px solid #ccc;
                        }

                        .cr_up_iframe {
                            position: fixed;
                            top: 0;
                            right: 0;
                            z-index: 1111111;
                            width: 50%;
                            height: calc(100% - 57px);
                            display: none;
                            border-left: 1px solid #ccc;
                        }

                        .small_btn {
                            padding: 1px 5px;
                            font-size: .675rem;
                        }
                    </style>
                    <script>
                        $(function () {
                            $(document).on('click', '.cr_up_iframe_btn .btn', function () {
                                $('.cr_up_iframe_btn').hide();
                                $('.cr_up_iframe').hide();
                                $('.cr_up_iframe').attr('src', '');
                                location = location;
                            });
                            $(document).on('click', '.cr_up_iframe_show', function () {
                                $('.cr_up_iframe_btn').show();
                                $('.cr_up_iframe').show();
                                $('.cr_up_iframe').attr('src', $(this).data('url'));
                            });
                            var aSearchCount = parseInt(<?= $aSearchCount ?>);
                            $(document).on('change', '.aSearchAdd', function () {
                                if (!$(this).data('add')) {
                                    $(this).children('option').first().remove();
                                    aSearchCount++;
                                    $.ajax({
                                        url: '<?= $url ?>/' + aSearchCount,
                                        method: 'post',
                                        success: function (data) {
                                            $('#searchRows').append(data);
                                        }
                                    });
                                    $(this).data('add', true);
                                }
                            });
                            $(document).on('change', '.crud_search_field', function () {
                                let field = $(this).val();
                                let number = $(this).data('number');
                                if (field.length) {
                                    let operators = $(this).children('option[value=' + field + ']').data('operators');
                                    let type = $(this).children('option[value=' + field + ']').data('type');
                                    let format = $(this).children('option[value=' + field + ']').data('format');
                                    let options = '';//'<option value=""></option>';
                                    $.each(operators, function (k, v) {
                                        options += '<option value="' + k + '">' + v + '</option>';
                                    });
                                    $(this).parent().next().children('select').html(options);
                                    if (type == 'array' && format == 'select') {
                                        let items = $(this).children('option[value=' + field + ']').data('items');
                                        let arraySelect = '<select class="form-control" name="ASearch[' + number + '][value]">';
                                        let options = '';
                                        $.each(items, function (k, v) {
                                            options += '<option value="' + k + '">' + v + '</option>';
                                        });
                                        arraySelect += options + '</select>';
                                        $(this).parent().next().next().html(arraySelect);
                                    } else if (type == 'string' && format == 'date') {
                                        $(this).parent().next().next().html('<input type="text" class="form-control" name="ASearch[' + number + '][value]" id="asearch_' + number + '_value">');
                                        let daterangepicker = {
                                            "autoclose": true,
                                            "format": "yyyy-mm-dd",
                                            "language": "ru"
                                        };
                                        jQuery('#asearch_' + number + '_value').kvDatepicker(daterangepicker);
                                    } else if (type == 'string' && format == 'date-time') {
                                        $(this).parent().next().next().html('<input type="text" class="form-control" name="ASearch[' + number + '][value]" id="asearch_' + number + '_value">');
                                        let daterangepicker2 = {
                                            "bootcssVer": 3,
                                            "icontype": "fas",
                                            "fontAwesome": true,
                                            "icons": {"leftArrow": "fa-arrow-left", "rightArrow": "fa-arrow-right"},
                                            "autoclose": true,
                                            "format": "yyyy-mm-dd hh:ii:ss",
                                            "timezone": "Europe\/Moscow",
                                            "language": "ru"
                                        };
                                        jQuery('#asearch_' + number + '_value').datetimepicker(daterangepicker2);
                                    } else {
                                        $(this).parent().next().next().html('<input type="text" class="form-control" name="ASearch[' + number + '][value]">');
                                    }
                                } else {
                                    $(this).parent().next().children('select').html('');
                                }
                            })
                            setTimeout(function () {
                                $('.scroll_div1').width($('#crud-grid table').width());
                            }, 1000);
                            $(".scroll_wrapper1").scroll(function () {
                                $(".scroll_wrapper2").scrollLeft($(".scroll_wrapper1").scrollLeft());
                            });
                            $(".scroll_wrapper2").scroll(function () {
                                $(".scroll_wrapper1").scrollLeft($(".scroll_wrapper2").scrollLeft());
                            });
                            $(document).on("pjax:success", "#crud-pjax", function (event) {
                                setTimeout(function () {
                                    $('.scroll_div1').width($('#crud-grid table').width());
                                }, 1000);
                            });
                        });
                    </script>
                    <div class="scroll_wrapper1">
                        <div class="scroll_div1">
                        </div>
                    </div>
                    <div class="scroll_wrapper2">
                        <div class="scroll_div2">
                            <?php Pjax::begin([
                                'id' => 'crud-pjax',
                                'timeout' => 50000,
                                'options' => [
                                    'class' => 'pjax-gridview',
                                ],
                            ]); ?>

                            <?php try {
                                echo GridView::widget([
                                    'id' => 'crud-grid',
                                    'dataProvider' => $dataProvider,
                                    'filterModel' => $model,
                                    'columns' => GridViewColumns::get($model, $type, $controller),
                                    'summaryOptions' => ['class' => 'summary mb-2'],
                                    'pager' => [
                                        'class' => LinkPager::class,
                                    ]
                                ]);
                            } catch (Throwable $e) {
                                Yii::error($e);
                                echo "Ошибка: " . $e->getMessage();
                            } ?>

                            <?php Pjax::end(); ?>
                        </div>
                    </div>
                </div>
                <!--.card-body-->
            </div>
            <!--.card-->
        </div>
        <!--.col-md-12-->
    </div>
    <!--.row-->
</div>
