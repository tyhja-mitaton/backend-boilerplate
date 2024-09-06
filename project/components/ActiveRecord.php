<?php


namespace app\components;

use app\components\helpers\MyHelper;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\validators\DateValidator;
use yii\validators\RangeValidator;

class ActiveRecord extends \yii\db\ActiveRecord
{
    public $onCreateSuccess;
    public $onUpdateSuccess;
    public $createScenario = false;
    public $updateScenario = false;
    public $indexScenario = false;
    public $editableScenario = false;
    /**
     * @var array ['field1', 'field2']
     */
    public array $removeFields = [];
    /**
     * @var array ['parent' => ['last_name' => 'parent_last_name'], 'relationName1' => [], 'relationName2' => ['filed1','field2'], 'relationName3->relationName' => ['filed1', 'field2']]
     */
    public array $relatedFields = [];

    /**
     * @var array
     */
    public array $skipInRelatedFields = [];


    /**
     * @param $name string
     * @param $data
     * @param $model
     * @param string $conditionField
     * @param array $extraFields
     */
    public function standartLink(string $name, $data, $model, string $conditionField = 'id', array $extraFields = []): void
    {
        if ($data && is_array($data) && count($data)) {
            $this->unlinkAll($name, true);
            foreach ($data as $arr) {
                $findModel = $model::findOne([$conditionField => $arr[$conditionField]]);
                if ($findModel) {
                    unset($arr[$conditionField]);
                    foreach ($arr as $k => $v) {
                        if (!ArrayHelper::isIn($k, $extraFields)) {
                            unset($arr[$k]);
                        }
                    }
                    $this->link($name, $findModel, $arr);
                }
            }
        } elseif (is_array($data) && empty($data)) {
            $this->unlinkAll($name, true);
        }
    }

    public function edit($field, $value, $validate = true): bool
    {
        $this->{$field} = $value;
        return $this->save($validate);
    }

    /**
     * @return array
     */
    public function fields(): array
    {
        $fields = parent::fields();
        $skipInRelatedFields = count($this->skipInRelatedFields) ? $this->skipInRelatedFields : $fields;
        foreach ($this->relatedFields as $relatedEntity => $relatedEntityFields) {
            $exploidRelatedEntity = explode('->', $relatedEntity);
            if (count($exploidRelatedEntity) > 1) {
                [$relatedEntity, $moreRelated] = $exploidRelatedEntity;
                if ($this->{$relatedEntity} && $this->{$relatedEntity}->{$moreRelated}) {
                    $newFields = !count($relatedEntityFields) ? $this->{$relatedEntity}->{$moreRelated}->attributes() : $relatedEntityFields;
                    foreach ($newFields as $fieldKey => $field) {
                        $fieldName = $field;
                        if (property_exists($this, $fieldKey)) {
                            $fieldName = $fieldKey;
                        }
                        if (!ArrayHelper::isIn($fieldName, $skipInRelatedFields)) {
                            $fields[$field] = function () use ($field, $relatedEntity, $moreRelated) {
                                return $this->{$relatedEntity}->{$moreRelated}->{$field};
                            };
                        }
                    }
                }
            } else {//if($this->{$relatedEntity})
                $newFields = !count($relatedEntityFields) && $this->{$relatedEntity} ? $this->{$relatedEntity}->attributes() : $relatedEntityFields;
                foreach ($newFields as $fieldKey => $field) {
                    $fieldName = $field;
                    if (property_exists($this, $fieldKey)) {
                        $fieldName = $fieldKey;
                    }
                    if (!ArrayHelper::isIn($fieldName, $skipInRelatedFields)) {
                        $fields[$fieldName] = function () use ($field, $relatedEntity) {
                            return $this->{$relatedEntity}?->{$field};
                        };
                    }
                }
            }
        }
        foreach ($this->removeFields as $removeField) {
            unset($fields[$removeField]);
        }
        return $fields;
    }

    /**
     * @return void
     */
    public function afterFind(): void
    {
        foreach ($this->relatedFields as $relatedEntity => $relatedEntityFields) {
            $exploidRelatedEntity = explode('->', $relatedEntity);
            if (count($exploidRelatedEntity) > 1) {
                [$relatedEntity, $moreRelated] = $exploidRelatedEntity;
                if ($this->{$relatedEntity} && $this->{$relatedEntity}->{$moreRelated}) {
                    $newFields = !count($relatedEntityFields) ? $this->{$relatedEntity}->{$moreRelated}->attributes() : $relatedEntityFields;
                    foreach ($newFields as $fieldKey => $field) {
                        $fieldName = $field;
                        if (property_exists($this, $fieldKey)) {
                            $fieldName = $fieldKey;
                        }
                        $this->{$fieldName} = $this->{$relatedEntity}->{$moreRelated}->{$field} ?? null;
                    }
                }
            } else if ($this->{$relatedEntity}) {
                $newFields = !count($relatedEntityFields) ? $this->{$relatedEntity}->attributes() : $relatedEntityFields;
                foreach ($newFields as $fieldKey => $field) {
                    $fieldName = $field;
                    if (property_exists($this, $fieldKey)) {
                        $fieldName = $fieldKey;
                    }
                    $this->{$fieldName} = $this->{$relatedEntity}->{$field} ?? null;
                }
            }
        }
        parent::afterFind();
    }

    /**
     * @return ActiveRecord
     */
    public function copy(): ActiveRecord
    {
        /** @var $new self */
        $new = new $this();
        $new->setScenario('create');
        $new->load($this->toArray(), '');
        $new->id = null;
        $new->save();
        return $new;
    }

    /**
     * @param $attribute
     * @param $params
     * @return bool
     */
    public function customDateValidator($attribute, $params): bool
    {
        $value = $this->$attribute;
        if (is_array($params) && ArrayHelper::keyExists('skipOnNull', $params) && $params['skipOnNull'] &&
            is_array($value) && ArrayHelper::keyExists('is', $value) && $value['is'] === 'NULL') {
            return true;
        }
        $validator = new DateValidator();
        foreach ($params as $param => $paramValue) {
            if (property_exists($validator, $param)) {
                $validator->$param = $paramValue;
            }
        }
        $validator->validateAttribute($this, $attribute);
        return true;
    }

    /**
     * @param $attribute
     * @param $params
     * @return bool
     */
    public function customRangeValidator($attribute, $params): bool
    {
        $value = $this->$attribute;
        if (is_array($params) && ArrayHelper::keyExists('skipOnNull', $params) && $params['skipOnNull'] &&
            is_array($value) && ArrayHelper::keyExists('is', $value) && $value['is'] === 'NULL') {
            return true;
        }
        $validator = new RangeValidator([
            'range' => ArrayHelper::keyExists('range', $params) ? $params['range'] : []
        ]);
        foreach ($params as $param => $paramValue) {
            if (property_exists($validator, $param)) {
                $validator->$param = $paramValue;
            }
        }
        $validator->validateAttribute($this, $attribute);
        return true;
    }

    /**
     * @param ActiveQuery $query
     * @param string $key
     * @return array
     */
    public static function attributesMap(ActiveQuery $query, string $key = 't'): array
    {
        $result = [];
        /* @var $model ActiveRecord */
        $model = (new $query->modelClass);
        foreach ($model->attributes() as $attribute) {
            $result[$attribute] = $key . '.' . $attribute;
        }
        return $result;
    }

    /**
     * @return array
     */
    public static function entityFields(): array
    {
        return [];
    }

    public static function getOperatorsByType($type = 'string', $format = null): array
    {
        if ($type === 'array') {
            return [
                '=' => 'равно',
                '!=' => 'не равно',
            ];
        }

        if ($type === 'integer' || ($type==='string' && ArrayHelper::isIn($format, ['date', 'date-time']))) {
            return [
                '<' => 'меньше',
                '>' => 'больше',
                '<=' => 'меньше равно',
                '>=' => 'больше равно',
                '=' => 'равно',
                '!=' => 'не равно',
            ];
        }
        return [
            '=' => 'равно',
            '!=' => 'не равно',
            'like' => 'содержит',
            'not like' => 'не содержит',
        ];
    }

    public static function searchFields($i, $aSearch, $model): string
    {
        $result = Html::beginTag('select', [
            'name' => 'ASearch[' . $i . '][field]',
            'class' => 'form-control crud_search_field',
            'data-number' => $i,
            'value' => ArrayHelper::keyExists($i, $aSearch) ? $aSearch[$i]['field'] : null
        ]);
        $titles = (new static)->attributeLabels();
        $result .= Html::tag('option', '', [
            'value' => ''
        ]);
        foreach (static::entityFields() as $field => $fieldData) {
            $fieldData['format'] = MyHelper::arrayValueNullIfNotExists($fieldData, 'format');
            $options = [
                'value' => $field,
                'data-type' => ArrayHelper::keyExists('type', $fieldData) ? $fieldData['type'] : '',
                'data-format' => ArrayHelper::keyExists('format', $fieldData) ? $fieldData['format'] : '',
            ];
            if ($fieldData['type'] === 'array') {
                $items = [];
                if (!ArrayHelper::keyExists('items', $fieldData)) {
                    $className = $model::class;
                    $map = strtoupper($field) . '_MAP';
                    if (is_array(constant("$className::$map"))) {
                        $items = constant("$className::$map");
                    }
                } else {
                    $items = $fieldData['items'];
                }
                if (count($items)) {
                    $options['data-items'] = Json::encode($items);
                }
            }
            $options['data-operators'] = Json::encode(self::getOperatorsByType($fieldData['type'], $fieldData['format']));
            if (ArrayHelper::keyExists($i, $aSearch) && $aSearch[$i]['field'] === $field) {
                $options['selected'] = 'selected';
            }
            $result .= Html::tag('option', $titles[$field], $options);
        }
        $result .= Html::endTag('select');
        return $result;
    }

}
