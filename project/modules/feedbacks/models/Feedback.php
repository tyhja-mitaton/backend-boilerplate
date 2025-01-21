<?php

namespace app\modules\feedbacks\models;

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
 * This is the model class for table "feedback".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $name [varchar(255)]
 * @property string $phone [varchar(100)]
 * @property string $email [varchar(255)]
 * @property string $file [varchar(255)]
 * @property int $user_id [int(11)]
 * @property int $mail_id [int(11)]
 * @property int $theme_id [int(11)]
 * @property string $text
 * @property string $ip
 * @property string $agree [enum('yes', 'no')]
 * @property string $answer
 * @property-read User|ActiveQuery $user
 * @property-read array $fileWithLink
 * @property-read ActiveQuery|Mail $mail
 * @property string $answer_at [datetime]
 * @property int $profile_id [int(11)]
 * @property-read Profile|ActiveQuery $profile
 * @property string $status [enum('new', 'open', 'answer')]
 */
class Feedback extends ActiveRecord implements YesOrNoInterface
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
        return 'feedback';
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

    public function getMail(): ActiveQuery|Mail
    {
        return $this->hasOne(Mail::class, [
            'id' => 'mail_id',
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
                        return $model->profile
                            ? Html::a(
                                $model->profile->email,
                                Url::toRoute(['/profiles/manage/view', 'id' => $model->profile->id]),
                                ['data-pjax' => 0]
                            ) . ' <br/>' . Html::a(
                                'Чеки',
                                Url::toRoute(['/receipts/manage/index', 'ReceiptIndex' => ['profile_id' => $model->profile->email]]),
                                ['data-pjax' => 0]
                            )
                            : null;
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

    public function getFileWithLink(): array
    {
        $photos = [];
        if ($this->file) {
            $ps = Json::decode($this->file);
            if ($ps) {
                foreach ($ps as $p) {
                    $photos[] = '/uploads/feedback/' . $p;
                }
            }
        }
        return $photos;
    }

}
