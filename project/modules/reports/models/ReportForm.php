<?php

namespace app\modules\reports\models;

use yii\base\Model;
use yii\helpers\ArrayHelper;

class ReportForm extends Model
{

    public $periods = [];

    private array $_attributes = [];


    public function __construct($config = [])
    {
        $this->_attributes = ReportsTemplate::getArrayAttributes();
        parent::__construct($config);
    }


    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return ArrayHelper::merge([
            [['periods'], 'validatePeriods'],
            ['periods', 'default', 'value' => []]
        ], ReportsTemplate::getArrayValidationRules());
    }

    public function validatePeriods()
    {
        if (!empty($this->periods)) {
            foreach ($this->periods as $period) {
                if (!isset($period['start']) || !isset($period['end'])) {
                    $this->addError('periods', 'Период должен содержать начало и конец');
                } else {
                    if (empty($period['start']) || empty($period['end'])) {
                        $this->addError('periods', 'Период должен содержать начало и конец');
                    } else {
                        if (strtotime($period['start']) > strtotime($period['end'])) {
                            $this->addError('periods', 'Начало периода должно быть меньше конца');
                        }
                        if (strtotime($period['start']) == strtotime($period['end'])) {
                            $this->addError('periods', 'Начало периода не может быть равно концу');
                        }
                    }
                }
            }
        }
    }

    /**
     * @return array
     * @throws \yii\base\InvalidConfigException
     */
    public function attributeLabels(): array
    {
        return ReportsTemplate::getArrayLabels();
    }

    /**
     * @return string
     */
    public function getArrayAttributes(): array
    {
        return $this->_attributes;
    }

    public function setArrayAttributes(array $arrayAttributes): void
    {
        foreach ($arrayAttributes as $key => $value) {
            if (array_key_exists($key, $this->_attributes)) {
                $this->_attributes[$key] = $value;
            } elseif ($key == 'periods') {
                $this->periods = $value;
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function __set($name, $value)
    {
        if (array_key_exists($name, $this->_attributes)) {
            $this->_attributes[$name] = $value;
        } else {
            parent::__set($name, $value);
        }
    }

    /**
     * @inheritdoc
     */
    public function __get($name)
    {
        if (array_key_exists($name, $this->_attributes)) {
            return $this->_attributes[$name];
        } else {
            return parent::__get($name);
        }
    }

    /**
     * @inheritdoc
     */
    public function __unset($name)
    {
        if (array_key_exists($name, $this->_attributes)) {
            unset($this->_attributes[$name]);
        } else {
            parent::__unset($name);
        }
    }

    /**
     * @return array
     */
    public function getNotEmptyAttributes(): array
    {
        $attributes = ['periods' => $this->periods];
        foreach ($this->getArrayAttributes() as $key => $value) {
            if (!empty($value) && $value != '0') {
                $attributes[$key] = $value;
            }
        }
        return $attributes;
    }

}