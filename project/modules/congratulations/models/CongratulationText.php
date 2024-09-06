<?php

namespace app\modules\congratulations\models;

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
 * This is the model class for table "congratulation".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $short [varchar(255)]
 * @property string $full [varchar(255)]
 * @property string $type [varchar(255)]
 * @property int $key [int(11)]
 */
class CongratulationText extends ActiveRecord implements YesOrNoInterface
{
    use FirstOrCreate;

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
        return 'congratulation_text';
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
