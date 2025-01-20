<?php

namespace app\modules\mails\models\TelegramSending;

use app\components\ActiveRecord;
use app\modules\mails\models\enums\SenderEventsEnum;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfile;
use yii\behaviors\TimestampBehavior;
use yii\helpers\Html;

/**
 * This is the model class for table "telegram_sending".
 *
 * @property int $id ID
 * @property string|null $title Заголовок
 * @property string $text Текст
 * @property int $status Статус
 * @property string|null $created_at Дата создания
 * @property string|null $updated_at Дата обновления
 *
 * @property TelegramSendingProfile[] $telegramSendingProfiles
 */
class TelegramSending extends ActiveRecord
{
    const STATUS_NEW = 1;
    const STATUS_SENDING = 2;
    const STATUS_ERROR = 3;
    const STATUS_END_SUCCESS = 4;
    const STATUS_END_WITH_ERRORS = 5;

    const STATUS_MAP = [
        self::STATUS_NEW => 'Новая',
        self::STATUS_SENDING => 'Отправляется',
        self::STATUS_ERROR => 'Ошибка',
        self::STATUS_END_SUCCESS => 'Завершена',
        self::STATUS_END_WITH_ERRORS => 'Завершена с ошибками',
    ];

    public $profile_ids = [];
    public $event_type = null;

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

    public static function tableName()
    {
        return 'telegram_sending';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [$this->attributes(), 'safe', 'on' => ['default', 'index']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Заголовок',
            'text' => 'Текст',
            'status' => 'Статус',
            'profile_ids' => 'Профили',
            'buttons' => 'Действия',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
        ];
    }

    /**
     * Gets query for [[TelegramSendingProfiles]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTelegramSendingProfiles()
    {
        return $this->hasMany(TelegramSendingProfile::class, ['telegram_sending_id' => 'id']);
    }

    public function beforeSave($insert)
    {

        if ($insert) {
            if (empty($this->status)) {
                $this->status = self::STATUS_NEW;
            }
        }
        return parent::beforeSave($insert);
    }

    public function save($runValidation = true, $attributeNames = null)
    {
        $result = parent::save($runValidation, $attributeNames);
        $this->profile_ids = SenderEventsEnum::from($this->event_type)->profileIds($this->profile_ids);
        if ($result && $this->profile_ids) {
            $this->saveTelegramSendingProfiles();
        }
        return $result;
    }

    private function saveTelegramSendingProfiles()
    {
        if (!$this->isNewRecord) {
            TelegramSendingProfile::deleteAll(['telegram_sending_id' => $this->id]);
        }
        foreach ($this->profile_ids as $profileId) {
            $record = new TelegramSendingProfile();
            $record->telegram_sending_id = $this->id;
            $record->profile_id = $profileId;
            $record->save();
        }
    }

    public static function entityFields(): array
    {
        return [
            "buttons" => [
                "type" => "string",
                "customValue" => true,
                "show" => function (self $model) {
                    return Html::a("Отправить", ["/mails/telegram-sending/send", "id" => $model->id], ['class' => 'btn btn-primary']);
                }
            ],
            "id" => [
                "title" => "ID",
                "type" => "integer",
                "format" => "int64",
                "import" => false,
                "creatable" => false,
                "updatable" => false
            ],
            "title" => [
                "type" => "string",
            ],
            "text" => [
                "type" => "string",
            ],
            "status" => [
                "type" => "array",
                "format" => "select",
                "map" => self::STATUS_MAP
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            "updated_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }
}
