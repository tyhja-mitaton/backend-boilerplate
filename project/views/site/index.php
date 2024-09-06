<?php

use app\components\ActiveRecord;
use app\components\FA;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Статистика';
$this->params['breadcrumbs'] = [['label' => $this->title]];
$this->registerJsFile(Yii::$app->homeUrl . 'js/highcharts.js');
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <?php
                $title = 'Статистика';
                $entities = [
                    [
                        'name' => 'Пользователи',
                        'className' => Profile::class,
                        'column' => 'created_at',
                        'conditions' => false
                    ],
                    [
                        'name' => 'Чеки',
                        'className' => Receipt::class,
                        'column' => 'created_at',
                        'conditions' => false
                    ],
                ];
                $table = 'receipt';
                $groupBy = false;//'action';
                $dateColumn = 'created_at';
                $types = false;
                if ($groupBy) {
                    $chart = [
                        'zoomType' => 'y',
                        'type' => 'spline',
                    ];
                    $legend = "{
        layout: 'vertical',
        align: 'right',
        verticalAlign: 'middle',
        labelFormatter: function() {
            var total = 0;
            for(var i=this.yData.length; i--;) { total += this.yData[i]; };
            return this.name + ' (' + $.formatNum(total) +  ')';
        }
    }";
                } else {
                    $chart = [
                        'type' => 'column',
                    ];
                    $legend = "{enabled: false}";
                }

                $by = ArrayHelper::keyExists('by', $_GET) ? (int)$_GET['by'] : 0;
                switch ($by) {
                    case 0:
                        $byLabel = '(по часам)';
                        $byEl = 'час';
                        break;
                    case 1:
                        $byLabel = '(по дням)';
                        $byEl = 'день';
                        break;
                }

                $db = Yii::$app->db;

                if ($by == 0) {

                    if (ArrayHelper::keyExists('day', $_GET) && $_GET['day']) {
                        $c1_date = $_GET['day'];
                    } else {
                        $c1_date = date('d.m.Y');
                    }
                    $day = strtotime($c1_date);


                    $routes = [];

                    for ($i = 0; $i < 24; $i++) {
                        foreach ($entities as $entity){
                            /* @var $className ActiveRecord */
                            $className = $entity['className'];
                            $row = $className::find();
                            $row->where(['between', $entity['column'],  date('Y-m-d H:i:s', $day + $i * 3600), date('Y-m-d H:i:s', $day + ($i + 1) * 3600 - 1)]);
                            if($entity['conditions']){
                                $row->andWhere($entity['conditions']);
                            }
                            $routes[$entity['name']][$i] = [
                                ($day + $i * 3600) * 1000,
                                $row->count(),
                            ];
                        }
                    }

                }

                if ($by == 1) {

                    if (ArrayHelper::keyExists('day', $_GET) && $_GET['day']) {
                        $c1_date = $_GET['day'];
                    } else {
                        $c1_date = date('01.m.Y');
                    }
                    $start = strtotime($c1_date);
                    $end = strtotime((new \DateTime($c1_date))->modify('+1 month')->format('01.m.Y'));

                    $routes = [];

                    for ($i = 0; $i < date('t', $start); $i++) {
                        foreach ($entities as $entity){
                            /* @var $className ActiveRecord */
                            $className = $entity['className'];
                            $row = $className::find();
                            $row->where(['between', $entity['column'],  date('Y-m-d H:i:s', $start + $i * 3600 * 24), date('Y-m-d H:i:s', $start + ($i + 1) * 3600 * 24 - 1)]);
                            if($entity['conditions']){
                                $row->andWhere($entity['conditions']);
                            }
                            $routes[$entity['name']][$i] = [
                                ($start + $i * 3600 * 24) * 1000,
                                $row->count(),
                            ];
                        }
                    }

                }

                $series = [];
                foreach ($routes as $key => $route) {
                    $series[] = [
                        'name' => $key,
                        'data' => $route,
                    ];
                }

                ?>

                <style>
                    #stat {
                        height: 400px;
                    }

                    .c1_datePickStatArea {
                        position: absolute;
                        top: 10px;
                        left: 0;
                        right: 0;
                        text-align: center;
                    }

                    .c1_datePickStat {
                        display: inline-block;
                        width: 200px;
                        text-align: center;
                    }

                    .preGridButtonsStat .btn {
                        z-index: 1;
                        position: relative;
                    }
                </style>

                <script>
                    $(document).ready(function () {

                        $('#stat').height($(window).height() - $('html').height() + $('#stat').height());

                        <?php if ( $by == 0 ): ?>
                        jQuery('#c1_date').kvDatepicker({
                            "autoclose": true,
                            "format": "dd.mm.yyyy",
                            "language": "ru",
                        }).on('change', function (e) {
                            location = location.pathname + '?by=<?= $by ?>&day=' + $(this).val();
                        });
                        <?php endif; ?>
                        <?php if ( $by == 1 ): ?>
                        $('#c1_date').kvDatepicker({
                            "autoclose": true,
                            "format": "mm.yyyy",
                            "language": "ru",
                        }).on('change', function (e) {
                            location = location.pathname + '?by=<?= $by ?>&day=01.' + $(this).val();
                        });
                        <?php endif; ?>
                        <?php if ( $by == 2 ): ?>
                        $('#c1_date').datetimepicker({
                            locale: 'ru',
                            viewMode: 'years',
                            format: 'YYYY'
                        }).on('dp.change', function (e) {
                            location = location.pathname + '?by=<?= $by ?>&day=' + e.date.format('L');
                        });
                        <?php endif; ?>

                        Highcharts.chart('stat', {
                            time: {
                                timezoneOffset: -180
                            },
                            chart: <?= json_encode($chart) ?>,
                            title: {
                                text: '<?= $title . ' ' . $byLabel ?>'
                            },
                            xAxis: {
                                type: 'datetime',
                                labels: {
                                    step: 1
                                }
                            },
                            yAxis: {
                                allowDecimals: false,
                                min: 0,
//                max: 100000,
//                type: 'logarithmic',
//                minorTickInterval: 0.1,
                                title: {
                                    text: 'Кол-во'
                                }
                            },
                            legend: <?= $legend ?>,
//            tooltip: {
//                shared: true
//            },
                            plotOptions: {
                                area: {
                                    stacking: 'normal',
                                    lineColor: '#666666',
                                    lineWidth: 1,
                                    marker: {
                                        lineWidth: 1,
                                        lineColor: '#666666'
                                    }

//                    fillColor: {
//                        linearGradient: {
//                            x1: 0,
//                            y1: 0,
//                            x2: 0,
//                            y2: 1
//                        },
//                        stops: [
//                            [0, Highcharts.getOptions().colors[0]],
//                            [1, Highcharts.Color(Highcharts.getOptions().colors[0]).setOpacity(0).get('rgba')]
//                        ]
//                    },
//                    marker: {
//                        radius: 2
//                    },
//                    lineWidth: 1,
//                    states: {
//                        hover: {
//                            lineWidth: 1
//                        }
//                    },
//                    threshold: null
                                }
                            },

                            series: <?= Json::encode($series) ?>
                        });

                    });
                </script>

                <div class="user-index" style="width: 100%;padding:10px;">

                    <div class="preGridButtons preGridButtonsStat">
                        <?= Html::a(FA::icon(FA::_BAR_CHART) . ' По часам', ['', 'by' => 0], [
                                'class' => 'btn btn-warning',
                            ] + (($by == 0) ? ['disabled' => 'disabled'] : [])) ?>
                        <?= Html::a(FA::icon(FA::_BAR_CHART) . ' По дням', ['', 'by' => 1], [
                                'class' => 'btn btn-warning',
                            ] + (($by == 1) ? ['disabled' => 'disabled'] : [])) ?>
                        <?php /*= Html::a(FA::icon(FA::_BAR_CHART).' По месяцам', ['', 'by'=>2], [
            'class' => 'btn btn-warning',
        ]+( ( $by==2 ) ? ['disabled'=>'disabled'] : [] ))*/ ?>

                        <?php
                        $c1_dateValue = null;
                        if ($by == 0) {
                            $c1_dateValue = $c1_date;
                        }
                        if ($by == 1) {
                            $c1_dateValue = mb_substr($c1_date, 3);
                        }

                        $location1 = null;
                        if ($by == 0) {
                            $location1 = Url::to(['', 'by' => $by, 'day' => date('d.m.Y', $day - 3600 * 24)]);
                        }
                        if ($by == 1) {
                            $location1 = Url::to(['', 'by' => $by, 'day' => (new \DateTime($c1_date))->modify('-1 month')->format('01.m.Y')]);
                        }

                        $location2 = null;
                        if ($by == 0) {
                            $location2 = Url::to(['', 'by' => $by, 'day' => date('d.m.Y', $day + 3600 * 24)]);
                        }
                        if ($by == 1) {
                            $location2 = Url::to(['', 'by' => $by, 'day' => (new \DateTime($c1_date))->modify('+1 month')->format('01.m.Y')]);
                        }
                        ?>
                        <div class="c1_datePickStatArea">
                            <div class="c1_datePick c1_datePickStat">
                                <div class="input-group">
                                    <div class="input-group-btn">
                                        <button type="button" title="Предыдущий <?= $byEl ?>" class="btn btn-default"
                                                aria-label="Bold"
                                                onclick="location = '<?= $location1 ?>';"><?= FA::icon(FA::_ARROW_LEFT) ?></button>
                                    </div>
                                    <?= Html::textInput('c1_date', $c1_dateValue, [
                                        'id' => 'c1_date',
                                        'class' => 'form-control',
                                        'title' => 'Открыть календарь',
                                    ]) ?>
                                    <div class="input-group-btn">
                                        <button type="button" title="Следующий <?= $byEl ?>" class="btn btn-default"
                                                aria-label="Bold"
                                                onclick="location = '<?= $location2 ?>';"><?= FA::icon(FA::_ARROW_RIGHT) ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="stat"></div>
                </div>
            </div>
        </div>
    </div>
</div>