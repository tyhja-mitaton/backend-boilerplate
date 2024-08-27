<?php

namespace app\modules\game\models;

use app\components\ActiveRecord;
use app\modules\profiles\models\Profile;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "game".
 *
 * @property int $id
 * @property int $profile_id Участник
 * @property int $question_number Номер вопроса
 * @property string $correct_answer_one
 * @property string $correct_answer_two
 * @property string $answer_one
 * @property string $answer_two
 * @property string $fingerprint Фингерпринт
 * @property string|null $ip_address IP-адрес
 * @property int $is_correct_answer Ответил верно
 * @property string|null $created_at Дата создания
 * @property string|null $updated_at Дата обновления
 *
 * @property Profile $profile
 */
class Game extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'game';
    }

    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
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
            [['profile_id', 'question_number', 'correct_answer_one', 'correct_answer_two', 'answer_one', 'answer_two', 'fingerprint', 'is_correct_answer'], 'required'],
            [['profile_id', 'question_number'], 'integer'],
            [['is_correct_answer'], 'boolean'],
            [['correct_answer_one', 'correct_answer_two', 'answer_one', 'answer_two'], 'string'],
            [['correct_answer_one', 'correct_answer_two', 'answer_one', 'answer_two'], 'in', 'range' => ['right', 'left']],
            [['created_at', 'updated_at'], 'safe'],
            [['fingerprint', 'ip_address'], 'string', 'max' => 255],
            [['profile_id'], 'exist', 'skipOnError' => true, 'targetClass' => Profile::class, 'targetAttribute' => ['profile_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Участник',
            'question_number' => 'Номер вопроса',
            'correct_answer_one' => 'Правильный ответ на первый вопрос',
            'correct_answer_two' => 'Правильный ответ на второй вопрос',
            'answer_one' => 'Ответ на первый вопрос',
            'answer_two' => 'Ответ на второй вопрос',
            'fingerprint' => 'Фингерпринт',
            'ip_address' => 'IP-адрес',
            'is_correct_answer' => 'Ответил верно',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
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
