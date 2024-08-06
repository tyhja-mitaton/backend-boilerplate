<?php

namespace app\models;

use app\components\ActiveRecord;
use app\components\traits\FirstOrCreate;
use Exception;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $parametr [varchar(255)]
 * @property string $value
 */
class SystemParametr extends ActiveRecord
{
    use FirstOrCreate;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_NOACTIVE = 'noactive';

    public const STATUS_MAP = [
        self::STATUS_ACTIVE => 'Активный',
        self::STATUS_NOACTIVE => 'Не активный',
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
        return 'system_parametr';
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
