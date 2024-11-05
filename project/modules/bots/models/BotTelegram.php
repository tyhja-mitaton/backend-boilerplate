<?php

namespace app\modules\bots\models;

use app\components\ActiveRecord;
use app\components\helpers\MyHelper;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\modules\mails\models\Mail;
use app\modules\profiles\models\Profile;
use app\modules\users\models\User;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * This is the model class for table "bot".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $user_id [int(11)]
 * @property-read User|ActiveQuery $user
 * @property int $profile_id [int(11)]
 * @property-read Profile|ActiveQuery $profile
 * @property int $chat_id [int(11)]
 * @property int $message_id [int(11)]
 * @property string $content
 * @property string $buttons
 * @property string $type [varchar(32)]
 * @property string $channel [enum('in', 'out')]
 * @property string $inline_reset [enum('yes', 'no')]
 * @property string $first_name first_name [varchar(100)]
 * @property string $username [varchar(100)]
 */
class BotTelegram extends ActiveRecord implements YesOrNoInterface
{
    use FirstOrCreate;

    public const STATUS_NEW = 'new';
    public const STATUS_OPEN = 'open';
    public const STATUS_ANSWER = 'answer';

    public const STATUS_MAP = [
        self::STATUS_NEW => 'Новый',
        self::STATUS_OPEN => 'В работе',
        self::STATUS_ANSWER => 'Отвечено',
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
     * @return string
     */
    public static function tableName(): string
    {
        return 'bot_telegram';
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

    public function getUser(): ActiveQuery|User
    {
        return $this->hasOne(User::class, [
            'id' => 'user_id',
        ]);
    }

    public function getProfile(): ActiveQuery|Profile
    {
        return $this->hasOne(Profile::class, [
            'id' => 'profile_id',
        ]);
    }


    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'Пользователь',
            'name' => 'Имя',
            'email' => 'Email',
            'mail_id' => 'ID Письма',
            'theme_id' => 'ID Темы',
            'phone' => 'Телефон',
            'agree' => 'Согласия с правилами',
            'profile_id' => 'Участник',
            'answer' => 'Ответ',
            'status' => 'Статус',
            'answer_at' => 'Дата ответа',
            'file' => 'Фото',
            'text' => 'Текст',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата изменения',
            'ip' => 'IP',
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
            'status' => [
                "type" => "array",
                "format" => "select",
                "items" => self::STATUS_MAP,
            ],
            'name' => [
                "type" => "string",
            ],
            'email' => [
                "type" => "string",
            ],
            'phone' => [
                "type" => "string",
            ],
            'text' => [
                "type" => "string",
            ],
            'theme_id' => [
                "type" => "integer",
            ],
            'answer' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    if (!$export && !$model->answer_at) {
                        return Html::a('Ответить', ['manage/answer', 'id' => $model->id], ['class' => 'btn btn-primary']);
                    }
                    return $model->answer;
                },
                "creatable" => false,
                "updatable" => false
            ],
            "answer_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'mail_id' => [
                "type" => "integer",
                "format" => "relation",
                "relationData" => [
                    "className" => Mail::class,
                    "table" => "mail",
                    "searchFields" => [
                        'id' => '='
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->mail ? Html::a($model->mail->id, Url::toRoute(['/mails/manage/view', 'id' => $model->mail->id]), ['data-pjax' => 0]) : null;
                    }
                ],
            ],
            'profile_id' => [
                "type" => "integer",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '='
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->profile ? Html::a($model->profile->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile->id]), ['data-pjax' => 0]) . ' <br/>' . Html::a('Чеки', Url::toRoute(['/receipts/manage/index', 'ReceiptIndex' => ['profile_id' => $model->profile->x5id]]), ['data-pjax' => 0]) : null;
                    }
                ],
            ],
            'ip' => [
                "type" => "string",
            ],
            'file' => [
                "type" => "object",
                "format" => "photos",
                "method" => 'getFileWithLink'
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

    public static function create($profileId, $messageText, $messageChatId, $messageId, $type, $channel, $first_name, $username): self
    {
        $model = new self();
        $model->profile_id = $profileId;
        $model->content = $messageText;
        $model->chat_id = $messageChatId;
        $model->message_id = $messageId;
        $model->type = $type;
        $model->channel = $channel;
        $model->first_name = $first_name;
        $model->username = $username;
        $model->save();

        return $model;
    }

}
