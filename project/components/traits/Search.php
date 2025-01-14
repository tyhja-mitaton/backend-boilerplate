<?php

namespace app\components\traits;

use app\components\ActiveRecord;
use app\components\helpers\MyHelper;
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\Sort;
use yii\db\ActiveQuery;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;

trait Search
{
    /**
     */
    public static function getQuery(ActiveQuery $query, $model): ActiveQuery
    {
        //var_dump($model);
        /* @var $className ActiveRecord */
        $className = $model::class;
        $table = "t.";
        $query->alias('t');
        foreach ($className::entityFields() as $field => $fieldData) {
            if ((ArrayHelper::keyExists($field, $model->attributes) || property_exists($model, $field)) && $model->{$field} != '') {
                $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
                if ($fieldData['type'] === 'string' && ArrayHelper::isIn($fieldData['format'], ['date', 'date-time'])) {
                    $formatView = Yii::$app->params[$fieldData['format'] . '-format-system'];
                    if ($fieldData['format'] == 'date') {
                        $dateFrom = date($formatView, strtotime(substr($model->{$field}, 0, 10))) . ' 00:00:00';
                        $dateTo = date($formatView, strtotime(substr($model->{$field}, 13, 10))) . ' 23:59:59';
                    } else {
                        $dateFrom = date($formatView, strtotime(substr($model->{$field}, 0, 19)));
                        $dateTo = date($formatView, strtotime(substr($model->{$field}, 21, 19)));
                    }
                    $query->andFilterWhere(['between', $table . $field, $dateFrom, $dateTo]);
                } elseif ($fieldData['format'] === 'relation') {
                    foreach ($fieldData['relationData']['searchFields'] as $searchField => $searchFieldOperator) {
                        $query->orFilterWhere([$searchFieldOperator, $fieldData['relationData']['table'] . "." . $searchField, $model->{$field}]);
                    }
                } elseif ($fieldData['type'] === 'string') {
                    $query->andFilterWhere(['like', $table . $field, $model->{$field}]);
                } else {
                    $query->andFilterWhere([$table . $field => $model->{$field}]);
                }
            }
        }
        return $query;
    }

    /**
     * @throws Exception
     * @throws \yii\base\Exception
     */
    public static function exportAjax($data = null): array
    {
        set_time_limit(0);
        $partSize = 200;      //  уменьшать, если недостаточно памяти
        $stepsByAjax = 2;       //  уменьшать, если недостаточно времени

        if (!$data) {
            $referer = Yii::$app->request->referrer;
            $parts = parse_url($referer);
            $query = ArrayHelper::keyExists('query', $parts) ? $parts['query'] : '';
            parse_str($query, $params);

            $modelName = self::class;
            $model = new $modelName();
            $count = $model->search($params, [], true);
            $filename = preg_replace('/[^a-z\d]/ui', '', $modelName::tableName()) . '_' . date('YmdHis') . '_' . Yii::$app->security->generateRandomString(10);
            $labels = [];
            $self = new self();
            foreach (self::entityFields() as $field => $fieldData) {
                if (!ArrayHelper::keyExists('exportable', $fieldData) || $fieldData['exportable'] === true) {
                    $labels[] = $self->attributeLabels()[$field];
                }
            }
            unset($self);
            $fp = fopen(Yii::getAlias('@app') . '/html/uploads/temp/' . $filename . '.csv', 'wb');
            fwrite($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($fp, $labels, ';');
            fclose($fp);

            return [
                'offset' => 0,
                'query' => $query,
                'count' => $count,
                'filename' => $filename,
            ];
        }
        $offset = ArrayHelper::keyExists('offset', $data) ? $data['offset'] : '';
        $query = ArrayHelper::keyExists('query', $data) ? $data['query'] : '';
        $count = ArrayHelper::keyExists('count', $data) ? $data['count'] : '';
        $filename = ArrayHelper::keyExists('filename', $data) ? $data['filename'] : '';
        parse_str($query, $params);
        $fp = fopen(Yii::getAlias('@app') . '/html/uploads/temp/' . $filename . '.csv', 'ab');

        $db = Yii::$app->db;

//        $tables = [
//            self::tableNameC()=>self::tableNameC(),
//            'user'=>'user',
//            'initiator'=>'user',
//        ];
//        $columnsInfo = [];
//        foreach ( $tables as $tkey => $table ) {
//            $columns = $db->createCommand('SHOW COLUMNS FROM {{%'.$table.'}}')->queryColumn();
//            foreach ( $columns as $column ) {
//                $columnsInfo[$column][] = $tkey;
//            }
//        }

        for ($i = 0; $i < $stepsByAjax; $i++) {

            $model = new self();
            /* @var $cc ActiveDataProvider */
            $sqlCommand = $model->search($params, [
                'limit' => $partSize,
                'offset' => $offset + $i * $partSize,
            ], false, [
//                ['user u', self::tableName().'.'.'user_id=`u`.id'],
//                ['user i', self::tableName().'.'.'initiator_id=`i`.id'],
            ]);

//            \A::p($cc->sql);
//            exit;
            $models = self::findBySql($db->createCommand($sqlCommand->sql, $sqlCommand->params)->getRawSql())->all();
            if (count($models) === 0) {
                return [
                    'offset' => 'end',
                    'filename' => $filename,
                ];
            }
            $className = self::class;
            foreach ($models as $model) {
//                $model = \A::fetch($model, $columnsInfo);
                $values = [];
                $f = 0;
                foreach (self::entityFields() as $field => $fieldData) {
                    if (!ArrayHelper::keyExists('exportable', $fieldData) || $fieldData['exportable'] === true) {
                        $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
                        //photos
                        if ($fieldData['type'] === 'object' && $fieldData['format'] === 'photos') {
                            $values[$f] = implode(', ', $model->{$fieldData['method']}());
                        }//date
                        elseif ($fieldData['type'] === 'string' && ArrayHelper::isIn($fieldData['format'], ['date', 'date-time'])) {
                            $format = Yii::$app->params[$fieldData['format'] . '-format-view'];
                            $values[$f] = $model->{$field} ? date($format, strtotime($model->{$field})) : null;
                        }//dropDownList
                        elseif ($fieldData['type'] === 'array' && $fieldData['format'] === 'select') {
                            $items = [];
                            if (!ArrayHelper::keyExists('items', $fieldData)) {
                                $map = strtoupper($field) . '_MAP';
                                if (is_array(constant("$className::$map"))) {
                                    $items = constant("$className::$map");
                                }
                            } else {
                                $items = $fieldData['items'];
                            }
                            $values[$f] = ArrayHelper::keyExists($model->{$field}, $items) ? $items[$model->{$field}] : null;
                        } elseif ($fieldData['format'] === 'relation' && ArrayHelper::keyExists('show', $fieldData['relationData'])) {
                            $call = $fieldData['relationData']['show'];
                            $val = $call($model, true);
                            $values[$f] = $val ? strip_tags($val) : null;
                        } else {
                            $values[$f] = isset($model->{$field}) ? $model->{$field} : null;
                        }
                        if (ArrayHelper::keyExists('customValue', $fieldData) && $fieldData['customValue'] && ArrayHelper::keyExists('show', $fieldData)) {
                            $call = $fieldData['show'];
                            $val = $call($model, true);
                            $values[$f] = $val ? strip_tags($val) : null;
                        }
                    }
                    $f++;
                }
                fputcsv($fp, $values, ';');
            }
        }

        fclose($fp);

        $nextOffset = $offset + $i * $partSize;
        if ($nextOffset >= $count) {
            $nextOffset = 'end';
        }

        return [
            'offset' => $nextOffset,
            'query' => $query,
            'count' => $count,
            'filename' => $filename,
        ];
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param ActiveRecord $model
     * @param array $params
     * @param null[] $limits
     * @param bool $count
     * @param null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws Exception
     */
    public static function genSearch(ActiveRecord $model, array $params, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        /* @var $className ActiveRecord */
        $className = $model::class;
        $limits = empty($limits) ? [
            'limit' => null,
            'offset' => null,
        ] : $limits;
        $query = $className::find();

        $pageSize = 20;
        if (ArrayHelper::keyExists('pagination_' . $model->tableName(), $_COOKIE)) {
            $pageSize = (int)$_COOKIE['pagination_' . $model->tableName()];
        }
        $joins = [];
        $relationFields = [];
        foreach ($className::entityFields() as $field => $fieldData) {
            $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
            if ($fieldData['format'] === 'relation') {
                $joins[] = $fieldData['relationData']['table'] . ' ' . $fieldData['relationData']['table'];
                $firstField = array_key_first($fieldData['relationData']['searchFields']);
                $relationFields[$field] = [
                    'asc' => [$fieldData['relationData']['table'] . '.' . $firstField => SORT_ASC],
                    'desc' => [$fieldData['relationData']['table'] . '.' . $firstField => SORT_DESC],
                    'label' => $firstField,
                    'default' => SORT_ASC,
                ];
            }
        }
        foreach ($joins as $joinTable) {
            $query->joinWith($joinTable);
        }
        $sort = new Sort([
            'attributes' => array_merge($model->attributes(), $relationFields),
            'enableMultiSort' => true,
            'defaultOrder' => [
                'id' => SORT_DESC,
            ]
        ]);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $pageSize,
            ],
            'sort' => $sort
        ]);

        $model->load($params);

        if (!$model->validate()) {
            return $dataProvider;
        }

        if ($count) {
            $query->select([
                'COUNT(*)',
            ]);
        }

        $query = self::getQuery($query, $model);

        if (ArrayHelper::keyExists('ASearch', $params)) {
            foreach ($params['ASearch'] as $k => $v) {
                if (strlen($v['field']) > 0){
                    if ($k === 1 || $params['ASearch'][$k - 1]['more'] === 'and') {
                        $query->andFilterWhere([$v['operator'], 't.' . $v['field'], $v['value']]);
                    } elseif ($params['ASearch'][$k - 1]['more'] === 'or') {
                        $query->orFilterWhere([$v['operator'], 't.' . $v['field'], $v['value']]);
                    }
                }
            }
            //echo $query->createCommand()->getRawSql();vd(1);
        }

        if (ArrayHelper::keyExists('limit', $limits) && $limits['limit']) {
            $query->limit = $limits['limit'];
        }
        if (ArrayHelper::keyExists('offset', $limits) && $limits['offset']) {
            $query->offset = $limits['offset'];
        }

        if ($count) {
            return $query->createCommand()->queryScalar();
        }

        //TODO: нуждается в доработке
        if ($relations !== null) {
            if (count($relations) > 0) {
                foreach ($relations as $rel) {
                    preg_match('/([\w\{\}%]+) (\w+)/', $rel[0], $res2);
                    $query->leftJoin('{{%' . $res2[1] . '}} ' . $res2[2], $rel[1]);
                }
                $select = [
                    '{{%' . self::tableName() . '}}.*',
                ];
                foreach ($relations as $rel) {
                    preg_match('/\w+ (\w+)/', $rel[0], $res);
                    $select[] = '`' . $res[1] . '`.*';
                }
                $query->select($select);
            }
            if (ArrayHelper::keyExists('sort', $params)) {
                $sort = str_starts_with($params['sort'], '-') ? 'DESC' : 'ASC';
                $query->orderBy(trim($params['sort'], '-') . ' ' . $sort);
            } else {
                $query->orderBy('id DESC');
            }
            return $query->createCommand();
        }

        return $dataProvider;
    }
}
