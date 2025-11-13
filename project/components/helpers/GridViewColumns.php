<?php

namespace app\components\helpers;

use app\components\ActiveRecord;
use app\components\CRUDController;
use kartik\daterange\DateRangePicker;
use Throwable;
use Yii;
use yii\grid\ActionColumn;
use yii\grid\CheckboxColumn;
use yii\grid\SerialColumn;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

class GridViewColumns
{
    /**
     * @param ActiveRecord $model string
     * @param $type string
     * @param CRUDController $controller
     * @return array
     */
    public static function get(ActiveRecord $model, string $type, CRUDController $controller): array
    {
        /* @var $className ActiveRecord */
        $className = $model::class;
        $columns = [
            ['class' => SerialColumn::class],
            [
                'class' => CheckboxColumn::class,
                'headerOptions' => [
                    'class' => 'cbColumn w30',
                ],
                'contentOptions' => [
                    'class' => 'cbColumn',
                ],
            ],
            [
                'class' => ActionColumn::class,
                'urlCreator' => static function ($action, $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'visibleButtons' => [
                    'view' => $controller->viewable($model),
                    'update' => $controller->updatable($model),
                    'delete' => $controller->deletable($model),
                ],
            ],
        ];

        return self::modelColumns($columns, $model, $className, $type);
    }

    public static function lightWord($field, $fieldData, $className, $str)
    {
        $class = explode("\\", $className);
        $search = Yii::$app->request->get(end($class));
        $ASearch = Yii::$app->request->get('ASearch');
        $result = $str;
        $words = [];
        if (is_array($ASearch) && count($ASearch)){
            foreach ($ASearch as $row){
                if ($row['field'] === $field) {
                    $words[] = Html::encode($row['value']);
                }
            }
        }
        if (ArrayHelper::keyExists($field, $search) && $search[$field]) {
            $words[] = $search[$field];
        }
        foreach ($words as $word){
            $result = preg_replace("/(" . $word . ")/iu", '<mark style="background-color: yellow;padding: 0">$1$2</mark>', $result);
        }
        return $result;
    }

    public static function modelColumns($columns, $model, $className, $type)
    {
        $i = count($columns);
        foreach ($className::entityFields() as $field => $fieldData) {
            //if creatable or updatable
            if (!ArrayHelper::keyExists($type, $fieldData) || $fieldData[$type] === true) {
                $columns[$i] = [];
                $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
                //photos
                if ($fieldData['type'] === 'object' && $fieldData['format'] === 'photos') {
                    $columns[$i] = [
                        'attribute' => $field,
                        'value' => static function ($model) use ($field, $fieldData) {
                            $data = $model->{$fieldData['method']}();
                            if ($data) {
                                $result = '';
                                foreach ($data as $photo) {
                                    $result .= Html::a('Посмотреть', $photo, [
                                        'class' => 'btn btn-sm btn-primary fancybox thumbnail',
                                        'rel' => $field . '-' . $model->id . '-img',
                                    ]);
                                }
                                return $result;
                            }
                            return $model->{$field};
                        },
                        'format' => 'raw'
                    ];
                } //date
                elseif ($fieldData['type'] === 'string' && ArrayHelper::isIn($fieldData['format'], ['date', 'date-time'])) {
                    $format = Yii::$app->params[$fieldData['format'] . '-format-view'];
                    $columns[$i] = [
                        'attribute' => $field,
                        'format' => 'raw',
                        'value' => static function ($model) use ($field, $format) {
                            $value = $model->{$field} && !ArrayHelper::isIn($model->{$field}, ['0000-00-00 00:00:00', '0000-00-00']) ? date($format, strtotime($model->{$field})) : null;
                            return $value !== null ? Html::encode($value) : null;
                        },
                        'filter' => DateRangePicker::widget([
                            'model' => $model,
                            'attribute' => $field,
                            'convertFormat' => true,
                            'pluginOptions' => [
                                'locale' => [
                                    'format' => $format
                                ],
                            ],
                        ]),
                    ];
                } //dropDownList
                elseif ($fieldData['type'] === 'array') {
                    $items = [];
                    if (!ArrayHelper::keyExists('items', $fieldData)) {
                        $map = strtoupper($field) . '_MAP';
                        if (is_array(constant("$className::$map"))) {
                            $items = constant("$className::$map");
                        }
                    } else {
                        $items = $fieldData['items'];
                    }
                    $columns[$i] = [
                        'attribute' => $field,
                        'format' => 'raw',
                        'value' => function ($model) use ($items, $field) {
                            return ArrayHelper::keyExists($model->{$field}, $items) ? $items[$model->{$field}] : null;
                        },
                        'filter' => $items,
                    ];
                } elseif ($fieldData['format'] === 'unserialize-printr') {
                    $columns[$i] = [
                        'format' => 'raw',
                        'attribute' => $field,
                        'value' => function ($model) use ($field) {
                            $fieldValue = $model->{$field} ? unserialize($model->{$field}) : '';
                            return ($fieldValue) ? Html::a('Посмотреть', 'javascript:;', [
                                    'class' => 'fancybox btn btn-sm btn-primary',
                                    'data-fancybox' => '',
                                    'data-src' => '#' . md5(get_class($model)) . $field,
                                ]) . '<div class="fbModalPre" style="display:none" id="' . md5(get_class($model)) . $field . '">' . '<pre>' . Html::encode(print_r($fieldValue, true)) . '</pre>' . '</div>' : '-';
                        },
                    ];
                } elseif ($fieldData['format'] === 'data-unserialize-printr') {
                    $columns[$i] = [
                        'format' => 'raw',
                        'attribute' => $field,
                        'value' => function ($model) use ($field) {
                            $file = Yii::getAlias('@app') . '/data/serialize/' . $field . '/' . $model->id . '.srz';
                            if (file_exists($file)) {
                                $v = @file_get_contents($file);
                                $fieldValue = unserialize($v);
                                return $fieldValue ? Html::a('Посмотреть', 'javascript:;', [
                                        'class' => 'fancybox btn btn-sm btn-primary',
                                        'data-fancybox' => '',
                                        'data-src' => '#' . md5(get_class($model)) . $field,
                                    ]) . '<div class="fbModalPre" style="display:none" id="' . md5(get_class($model)) . $field . '">' . '<pre>' . Html::encode(print_r($fieldValue, true)) . '</pre>' . '</div>' : '-';
                            }
                            return '';
                        },
                    ];
                } elseif ($fieldData['format'] === 'json-renderer') {
                    $columns[$i] = [
                        'format' => 'raw',
                        'attribute' => $field,
                        'value' => function ($model) use ($field) {
                            $fieldValue = $model->{$field} ?: '';
                            return '<div class="json-renderer json-rootCollapsableIfBig" data-big="' . ((int)(mb_strlen($fieldValue) >= 150)) . '">' . Html::encode($fieldValue) . '</div>';
                        },
                    ];
                } elseif ($fieldData['type'] == 'string' && $fieldData['format'] == 'image') {
                    $columns[$i] = [
                        'attribute' => $field,
                        'format' => 'raw',
                        'value' => function ($model) use ($items, $field) {
                            if (empty($model->$field)) {
                                return null;
                            }
                            return  Html::a('Посмотреть', Url::to([$model->$field]), [
                                'class' => 'btn btn-sm btn-primary fancybox thumbnail',
                                'rel' => $field . '-' . $model->id . '-img',
                            ]);
                        },
                        'filter' => false,
                    ];
                }//relations
                else {
                    $columns[$i] = [
                        'attribute' => $field,
                        'format' => 'raw',
                        'value' => static function ($model) use ($field, $fieldData, $className) {
                            return self::lightWord($field, $fieldData, $className, $model->{$field});
                        }
                    ];
                }
                if ($fieldData['format'] === 'relation' && ArrayHelper::keyExists('show', $fieldData['relationData'])) {
                    $columns[$i]['attribute'] = $field;
                    $columns[$i]['format'] = 'raw';
                    $columns[$i]['value'] = static function ($model) use ($fieldData) {
                        $call = $fieldData['relationData']['show'];
                        return $call($model);
                    };
                }
                if (ArrayHelper::keyExists('customValue', $fieldData) && $fieldData['customValue'] && ArrayHelper::keyExists('show', $fieldData)) {
                    $columns[$i]['value'] = static function ($model) use ($field, $fieldData, $className) {
                        $call = $fieldData['show'];
                        return self::lightWord($field, $fieldData, $className, $call($model));
                    };
                }
                //editable
                if (ArrayHelper::keyExists('editable', $fieldData) && $fieldData['editable'] === true) {
                    $oldColumn = $columns[$i];
                    $columns[$i] = [
                        'attribute' => $field,
                        'format' => 'raw',
                        'value' => function ($model) use ($field, $fieldData, $oldColumn, $className) {
                            if ($fieldData['type'] === 'array') {
                                $type = 'select';
                                $items = ['data-source' => $oldColumn['filter']];
                                $content = ArrayHelper::keyExists($model->{$field}, $oldColumn['filter']) ? $oldColumn['filter'][$model->{$field}] : null;
                            } else {
                                $type = 'text';
                                $items = [];
                                $content = $model->{$field};
                            }
                            return Html::tag('span', self::lightWord($field, $fieldData, $className, Html::encode($content)), array_merge([
                                'class' => 'editable',
                                'data-type' => $type,
                                'data-url' => Url::to(['editable', 'field' => $field]),
                                'data-pk' => $model->id,
                                'data-name' => $field,
                                'data-value' => $model->{$field},
                            ], $items));
                        },
                    ];
                    if ($fieldData['type'] === 'array') {
                        $columns[$i]['filter'] = $oldColumn['filter'];
                    }
                }
                $i++;
            }
        }
        return $columns;
    }

}