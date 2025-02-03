<?php

namespace app\modules\mails\models\TelegramSendingProfile;

use app\components\ActiveRecord;
use app\components\telegram\CustomMessage;
use app\extensions\dicr\helper\Html;
use app\modules\bots\models\bot\Telegram;
use app\modules\mails\models\enums\MessageButtonsEnum;
use app\modules\mails\models\enums\SenderEventsEnum;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\profiles\models\Profile;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "telegram_sending_profile".
 *
 * @property int $id ID
 * @property int $telegram_sending_id ID рассылки
 * @property int $profile_id ID профиля
 * @property int $status Статус
 * @property int $event Тип рассылки
 * @property string|null $created_at Дата создания
 * @property string|null $updated_at Дата обновления
 *
 * @property Profile $profile
 * @property TelegramSending $telegramSending
 */
class TelegramSendingProfile extends ActiveRecord
{
    const STATUS_NEW = 1;
    const STATUS_ERROR = 2;
    const STATUS_SUCCESS = 3;

    const STATUS_MAP = [
        self::STATUS_NEW => 'Новая',
        self::STATUS_ERROR => 'Ошибка',
        self::STATUS_SUCCESS => 'Успешно',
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

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'telegram_sending_profile';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['telegram_sending_id', 'profile_id'], 'required'],
            [['telegram_sending_id', 'profile_id', 'status', 'event'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['profile_id'], 'exist', 'skipOnError' => true, 'targetClass' => Profile::class, 'targetAttribute' => ['profile_id' => 'id']],
            [['telegram_sending_id'], 'exist', 'skipOnError' => true, 'targetClass' => TelegramSending::class, 'targetAttribute' => ['telegram_sending_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'actions' => 'Действия',
            'id' => 'ID',
            'telegram_sending_id' => 'Рассылка',
            'profile_id' => 'Профиль',
            'status' => 'Статус',
            'event' => 'Тип рассылки',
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

    /**
     * Gets query for [[TelegramSending]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTelegramSending()
    {
        return $this->hasOne(TelegramSending::class, ['id' => 'telegram_sending_id']);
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

    public static function entityFields(): array
    {
        return [
            "actions" => [
                "type" => "string",
                "customValue" => true,
                "show" => function (self $model) {
                    if ($model->status == self::STATUS_NEW) {
                        return null;
                    }
                    return Html::a("Отправить еще раз", ["/mails/telegram-sending-history/resend", "id" => $model->id], ['class' => 'btn btn-sm btn-primary']);
                }
            ],
            "id" => [
                "title" => "ID",
                "type" => "integer",
            ],
            "telegram_sending_id" => [
                "title" => "Рассылка",
                "type" => "integer",
                "customValue" => true,
                "show" => function (self $model) {
                    return Html::a($model->telegramSending->title ?: '[empty title]', ['/mails/telegram-sending/view', 'id' => $model->telegramSending->id]);
                }
            ],
            "profile_id" => [
                "title" => "Телеграм ID",
                "type" => "integer",
                "customValue" => true,
                "show" => function (self $model) {
                    return Html::a($model->profile->telegram_id, ['/profiles/manage/view', 'id' => $model->profile->id])
                        . (!empty($model->profile->receipts) ? " (" . Html::a("Чеки", ['/receipts/manage/view', 'id_profile' => $model->profile->id]) . ")" : '(Чеки отсутствуют)');
                }
            ],
            "status" => [
                "title" => "Статус",
                "type" => "array",
                "format" => "select",
                "map" => self::STATUS_MAP,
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
                "title" => "Дата создания",
                "type" => "string",
                "format" => "date-time",
            ],
            "updated_at" => [
                "title" => "Дата обновления",
                "type" => "string",
                "format" => "date-time",
            ],
        ];
    }

    /**
     * @return bool|ServerResponse|string
     */
    public function send()
    {
        $text = "<b>" . $this->telegramSending->title . "</b>\n\n" . $this->telegramSending->text;
        $message = new CustomMessage(new Telegram(['profile' => $this->profile]));
        $buttons = [];
        if (!empty($this->telegramSending->buttons)) {
            foreach ($this->telegramSending->buttons as $button) {
                $buttons[] = MessageButtonsEnum::from($button)->button();
            }
        }
        $message->setButtons($buttons);
        return $message->execute($text, $this->profile->telegram_id);
    }
}
