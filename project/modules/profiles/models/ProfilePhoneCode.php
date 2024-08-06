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
 * @property string $phone [varchar(255)]
 * @property string $ip [varchar(100)]
 * @property int $code [int(11)]
 */
class ProfilePhoneCode extends ActiveRecord
{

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

    public function load($data, $formName = null): bool
    {
        $load = parent::load($data, $formName);
        if ($this->phone){
            $this->phone = preg_replace('/\D/', '', $this->phone);
        }
        return $load;
    }

    /**
     * @throws Exception
     */
    public function beforeSave($insert): bool
    {
        if ($insert){
            $this->ip = Yii::$app->request->userIP;
            $this->code = random_int(1000, 9999);
        }
        return parent::beforeSave($insert);
    }

    /**
     * @return string
     */
    public static function tableName(): string
    {
        return 'profile_phone_code';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['phone'], 'required', 'on' => ['sendPhoneCode']],
            [['phone'], 'match', 'pattern' => '/7+\d{10}$/'],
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
