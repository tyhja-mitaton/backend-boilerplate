<?php

namespace app\modules\profiles\models;

use app\components\ActiveRecord;
use Exception;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "profile".
 *
 * @property int $id
 * @property string|null $status
 * @property string $created_at
 * @property string $updated_at
 * @property string $state [varchar(255)]
 * @property string $verifier [varchar(255)]
 * @property string $nonce [varchar(255)]
 * @property string $code [varchar(255)]
 * @property string $challenge [varchar(255)]
 * @property string $ip [varchar(100)]
 * @property string $data
 * @property string $access_token
 * @property string $refresh_token
 * @property int $profile_id [int(11)]
 * @property int $5kaid [int(11)]
 */
class Profile5kaid extends ActiveRecord
{

    public const STATUS_START = 'start';
    public const STATUS_FINISH = 'finish';

    public const STATUS_MAP = [
        self::STATUS_START => 'Начал',
        self::STATUS_FINISH => 'Завершил',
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
        return 'profile_5kaid';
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
            'status' => 'Статус',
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
            "status" => [
                "type" => "array",
                "format" => "select",
            ],

        ];
    }

}
