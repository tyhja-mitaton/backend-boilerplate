<?php

namespace app\modules\mails\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use yii\behaviors\TimestampBehavior;

/**
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $mail_id [int(11)]
 * @property string $status [varchar(20)]
 * @property string $status_at [date]
 * @property string $data
 */
class MailEvent extends ActiveRecord implements YesOrNoInterface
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
        return 'mail_event';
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
        ];
    }

}
