<?php

namespace app\modules\reports\models;

use Yii;

/**
 * This is the model class for table "report_content".
 *
 * @property string $attribute
 * @property string|null $subAttribute
 * @property int $value
 * @property string $date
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
            [['attribute', 'value', 'date', 'finish'], 'required'],
            [['value', 'finish'], 'integer'],
            [['date'], 'date', 'format' => 'php:Y-m-d'],
            [['attribute', 'subAttribute'], 'string', 'max' => 255],
            [['attribute', 'subAttribute', 'date'], 'unique', 'targetAttribute' => ['attribute', 'subAttribute', 'date']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'attribute' => 'Attribute',
            'subAttribute' => 'Sub Attribute',
            'value' => 'Value',
            'date' => 'Date',
            'finish' => 'Finish',
        ];
    }
}
