<?php

namespace app\modules\mails\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "mail".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $email [varchar(255)]
 * @property int $profile_id [int(11)]
 * @property int $user_id [int(11)]
 * @property string $job_id [varchar(255)]
 * @property string $params
 * @property string $subject [varchar(255)]
 * @property string $template [varchar(255)]
 * @property string $view [varchar(255)]
 * @property string $sent [varchar(3)]
 * @property string $sent_at [datetime]
 * @property string $sent_data
 * @property string $delivered [varchar(3)]
 * @property string $delivered_at [datetime]
 * @property string $delivered_data
 * @property string $opened [varchar(3)]
 * @property string $opened_at [datetime]
 * @property string $opened_data
 * @property string $unsubscribed [varchar(3)]
 * @property string $unsubscribed_at [datetime]
 * @property string $unsubscribed_data
 * @property string $soft_bounced [varchar(3)]
 * @property string $soft_bounced_at [datetime]
 * @property string $soft_bounced_data
 * @property string $hard_bounced [varchar(3)]
 * @property string $hard_bounced_at [datetime]
 * @property string $hard_bounced_data
 * @property string $spam [varchar(3)]
 * @property string $spam_at [datetime]
 * @property string $spam_data
 * @property string $project_key [varchar(100)]
 */
class Mail extends ActiveRecord implements YesOrNoInterface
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
        return 'mail';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe', 'on' => ['default', 'index']],
            [['email'], 'required'],
        ];
    }


    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'email' => 'Email',
            'profile_id' => 'Участник',
            'user_id' => 'Пользователь',
            'job_id' => 'ID письма',
            'params' => 'Параметры',
            'project_key' => 'Проект',
            'subject' => 'Тема',
            'template' => 'Шаблон',
            'view' => 'Шаблон',
            'sent' => 'Отправлен',
            'sent_at' => 'Дата отправления',
            'sent_data' => 'Ответ отправления',
            'delivered' => 'Доставлен',
            'delivered_at' => 'Дата доставления',
            'delivered_data' => 'Ответ доставления',
            'opened' => 'Открыт',
            'opened_at' => 'Дата открытия',
            'opened_data' => 'Ответ открытия',
            'unsubscribed' => 'Отписался',
            'unsubscribed_at' => 'Дата отписки',
            'unsubscribed_data' => 'Ответ отписки',
            'soft_bounced' => 'Soft bounce',
            'soft_bounced_at' => 'Дата soft bounce',
            'soft_bounced_data' => 'Ответ soft bounce',
            'hard_bounced' => 'Hard bounce',
            'hard_bounced_at' => 'Дата hard bounce',
            'hard_bounced_data' => 'Ответ hard bounce',
            'spam' => 'Жалоба на спам',
            'spam_at' => 'Дата жалобы на спам',
            'spam_data' => 'Ответ жалобы на спам',
            'created_at' => 'Создан',
            'updated_at' => 'Изменен',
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
            "sent_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            "job_id" => [
                "type" => "string",
            ],
            "email" => [
                "type" => "string",
            ],
            "params" => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            "project_key" => [
                "type" => "string",
            ],
            "template" => [
                "type" => "string",
                //"type" => "array",
                //"format" => "select",
                //"items" => ArrayHelper::map(Yii::$app->params['uniSender']['templates'], 'id', 'title')
            ],
            "sent" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "delivered" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "opened" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "unsubscribed" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "soft_bounced" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "hard_bounced" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            "spam" => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
        ];
    }

}
