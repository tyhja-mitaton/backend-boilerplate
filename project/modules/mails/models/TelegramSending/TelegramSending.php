<?php

namespace app\modules\mails\models\TelegramSending;

use app\components\ActiveRecord;
use app\modules\mails\models\enums\MessageButtonsEnum;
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
 * @property int $auto_sending_period Периодичность авто-рассылки
 * @property int $event Тип рассылки
 * @property array $profile_ids Профили
 * @property array $buttons Кнопки
 * @property string|null $created_at Дата создания
 * @property string|null $updated_at Дата обновления
 * @property string|null $sending_at Дата рассылки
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
    const STATUS_WAITING = 6;
    const STATUS_STOPPED = 7;

    const STATUS_MAP = [
        self::STATUS_NEW => 'Новая',
        self::STATUS_SENDING => 'Отправляется',
        self::STATUS_ERROR => 'Ошибка',
        self::STATUS_END_SUCCESS => 'Завершена',
        self::STATUS_END_WITH_ERRORS => 'Завершена с ошибками',
        self::STATUS_WAITING => 'Ожидает следующей отправки',
        self::STATUS_STOPPED => 'Остановлена',
    ];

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
            'auto_sending_period' => 'Периодичность авто-рассылки (в днях)',
            'event' => 'Тип рассылки',
            'profile_ids' => 'Профили',
            'buttons' => 'Кнопки',
            'actions' => 'Действия',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
            'sending_at' => 'Дата рассылки',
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
        $this->profile_ids = SenderEventsEnum::from($this->event)->profileIds($this->profile_ids);
        return parent::beforeSave($insert);
    }

    public function save($runValidation = true, $attributeNames = null)
    {
        $result = parent::save($runValidation, $attributeNames);
        return $result;
    }

    public function saveTelegramSendingProfiles()
    {
        if (!$this->isNewRecord) {
            TelegramSendingProfile::deleteAll(['telegram_sending_id' => $this->id, 'status' => TelegramSendingProfile::STATUS_NEW]);
        }
        foreach ($this->profile_ids as $profileId) {
            $record = new TelegramSendingProfile();
            $record->telegram_sending_id = $this->id;
            $record->profile_id = $profileId;
            $record->event = $this->event;
            $record->save();
        }
    }

    public static function entityFields(): array
    {
        return [
            "actions" => [
                "type" => "string",
                "customValue" => true,
                "show" => function (self $model) {
                    return empty($model->auto_sending_period)
                        ? Html::a("Отправить", ["/mails/telegram-sending/send", "id" => $model->id], ['class' => 'btn btn-sm btn-primary'])
                        : ($model->status === self::STATUS_STOPPED
                            ? Html::a("Возобновить", ["/mails/telegram-sending/start", "id" => $model->id], ['class' => 'btn btn-sm btn-success'])
                            : ($model->status === self::STATUS_SENDING
                                ? ""
                                : Html::a("Остановить", ["/mails/telegram-sending/stop", "id" => $model->id], ['class' => 'btn btn-sm btn-danger'])));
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
            'buttons' => [
                "type" => "array",
                "customValue" => true,
                "show" => function (self $model) {
                    if (empty($model->buttons)) {
                        return null;
                    }
                    $buttons = "";
                    foreach ($model->buttons as $button) {
                        $buttons .= MessageButtonsEnum::tryFrom($button)->badge() . " ";
                    }
                    return $buttons;
                },
                "items" => MessageButtonsEnum::list(),
                "format" => "select",
                "creatable" => false,
                "updatable" => false
            ],
            "status" => [
                "type" => "array",
                "format" => "select",
                "map" => self::STATUS_MAP
            ],
            "auto_sending_period" => [
                "type" => "int",
            ],
            "event" => [
                "type" => "array",
                "format" => "select",
                "customValue" => true,
                "show" => function (self $model) {
                    return !empty($model->event) ? SenderEventsEnum::tryFrom($model->event)->badge() : '';
                },
                "items" => SenderEventsEnum::list(),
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
            "sending_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }
}
