<?php

namespace app\modules\purchase\models;

use app\components\ActiveRecord;
use app\modules\profiles\models\Profile;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "purchase".
 *
 * @property int $id
 * @property int $profile_id Участник
 * @property int $number Номер заказа
 * @property string $is_valid Подтвержденный заказ
 * @property string $created_at Дата создания записи
 *
 * @property Profile $profile
 */
class Purchase extends ActiveRecord
{
    /**
     * @return string
     */
    public static function tableName()
    {
        return 'purchase';
    }

    public function behaviors()
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                ],
                'value' => function () {
                    return date("Y-m-d H:i:s");
                },
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['profile_id', 'number', 'is_valid'], 'required'],
            [['profile_id', 'number'], 'integer'],
            [['is_valid'], 'string'],
            [['is_valid'], 'default', 'value' => 'no'],
            [['created_at'], 'safe'],
            [['profile_id'], 'exist', 'skipOnError' => true, 'targetClass' => Profile::class, 'targetAttribute' => ['profile_id' => 'id']],
        ];
    }

    public function beforeSave($insert)
    {
        return parent::beforeSave($insert);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Участник',
            'profile_number' => 'Телефон участника',
            'number' => 'Номер заказа',
            'is_valid' => 'Подтвержденный заказ',
            'created_at' => 'Дата добавления',
        ];
    }

    /**
     * Gets query for [[Profile]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProfile()
    {
        return $this->hasOne(Profile::class, ['id' => 'profile_id']);
    }
}
