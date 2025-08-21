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
            [['profile_id', 'number'], 'required'],
            [['profile_id', 'number'], 'integer'],
            [['is_valid'], 'string'],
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
            'profile_id' => 'Пользователь',
            'profile_email' => 'Email',
            'profile_number' => 'Телефон',
            'number' => 'Номер заказа',
            'city' => 'Город',
            'result' => 'Результат',
            'is_valid' => 'Подтвержденный заказ',
            'purchase_date' => 'Дата заказа',
            'created_at' => 'Дата загрузки',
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
