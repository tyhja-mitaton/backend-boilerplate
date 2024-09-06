<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;

/**
 * This is the model class for table "receipt".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $name [varchar(255)]
 * @property int $tin [bigint(20)]
 * @property string $status [varchar(10)]
 * @property int $group [int(11)]
 * @property string $type [varchar(10)]
 */
class ReceiptTin extends ActiveRecord implements YesOrNoInterface
{
    use Search;
    use FirstOrCreate;

    public $createScenario = 'create';
    public $updateScenario = 'update';

    public const STATUS_WHITE = 'white';
    public const STATUS_BLACK = 'black';

    public const STATUS_MAP = [
        self::STATUS_WHITE => 'Белый',
        self::STATUS_BLACK => 'Черный',
    ];

    public const TYPE_STORE = 'store';
    public const TYPE_NET = 'net';

    public const TYPE_MAP = [
        self::TYPE_STORE => 'Магазин',
        self::TYPE_NET => 'ТСеть',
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
        return 'receipt_tin';
    }


    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['tin'], 'unique', 'on' => ['create', 'update']],
            [['name', 'tin', 'status', 'type'], 'required', 'on' => ['create', 'update']],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'type' => 'Тип',
            'tin' => 'ИНН',
            'status' => 'Статус',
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
            'name' => [
                "type" => "string",
                "editable" => true
            ],
            'tin' => [
                "type" => "integer",
                "editable" => true
            ],
            'type' => [
                "type" => "array",
                "format" => "select",
                "items" => self::TYPE_MAP,
                "editable" => true
            ],
            'status' => [
                "type" => "array",
                "format" => "select",
                "items" => self::STATUS_MAP,
                "editable" => true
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

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param null[] $limits
     * @param bool $count
     * @param null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws Exception
     */
    public function search(array $params, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        return self::genSearch($this, $params, $limits, $count, $relations);
    }
}
