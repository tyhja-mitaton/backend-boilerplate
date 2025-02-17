<?php

namespace app\modules\poll\models;

use app\components\ActiveRecord;
use app\components\telegram\PollQuestion;
use app\modules\profiles\models\Profile;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "poll_report".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property string $question
 * @property string $answer
 */
class PollReport extends ActiveRecord
{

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
     * @return string
     */
    public static function tableName(): string
    {
        return 'poll_report';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Участник',
            'question' => 'Вопрос',
            'answer' => 'Ответ',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата изменения',
        ];
    }

    public static function entityFields(): array
    {
        return [
            "id" => [
                "title" => "ID",
                "type" => "integer",
                "format" => "int64",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "question" => [
                "type" => "array",
                "format" => "select",
                "items" => array_diff(PollQuestion::QUESTIONS, [PollQuestion::QUESTIONS[4]]),
                "customValue" => true,
                "show" => function ($model, $export = true) {
                    /* @var $model self */
                    return $model->question;
                },
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "answer" => [
                "type" => "string",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'profile_id' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'email' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return Html::a($model->profile?->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile_id]), ['data-pjax' => 0]);
                    }
                ],
            ],
        ];
    }

    public function getProfile(): ActiveQuery|Profile
    {
        return $this->hasOne(Profile::class, [
            'id' => 'profile_id',
        ]);
    }

    public static function create($question, $text, $profileId)
    {
        $model = new self();
        $model->question = $question;
        $model->answer = $text;
        $model->profile_id = $profileId;
        $model->save(false);
    }
}