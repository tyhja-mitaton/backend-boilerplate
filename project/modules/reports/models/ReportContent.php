<?php

namespace app\modules\reports\models;

use Yii;

/**
 * This is the model class for table "report_content".
 *
 * @property string $attribute
 * @property string|null $sub_attribute
 * @property int $value
 * @property string $start
 * @property string $end
 * @property int|boolean $finish
 */
class ReportContent extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'report_content';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['attribute', 'value', 'start', 'end', 'finish'], 'required'],
            [['value'], 'integer'],
            [['value', 'finish'], 'default', 'value' => 0],
            [['finish'], 'boolean'],
            [['start', 'end'], 'date', 'format' => 'php:Y-m-d H:i:s'],
            [['attribute', 'sub_attribute'], 'string', 'max' => 255],
            [['attribute', 'sub_attribute', 'start', 'end'], 'unique', 'targetAttribute' => ['attribute', 'sub_attribute', 'start', 'end']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'attribute' => 'Attribute',
            'sub_attribute' => 'Sub Attribute',
            'value' => 'Value',
            'start' => 'Start',
            'end' => 'End',
            'finish' => 'Finish',
        ];
    }
}
