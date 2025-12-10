<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\interfaces\ProductConstantsInterface;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;

/**
 * This is the model class for table "receipt-gtin".
 *
 * @property int $id
 * @property string $name [varchar(255)]
 * @property string $gtin [varchar(15)]
 * @property string $status [varchar(10)]
 * @property int $group [int(11)]
 * @property string $created_at
 * @property string $updated_at
 *
 * @property-read string $groupName
 */
class ReceiptGTin extends ActiveRecord implements ProductConstantsInterface
{
    use Search;
    use FirstOrCreate;

    public $createScenario = 'create';
    public $updateScenario = 'update';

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
        return 'receipt_gtin';
    }


    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['check_products'], 'safe'],
            [['status', 'group'], 'required', 'on' => ['create', 'update']],
        ];
    }

    public function getGroupName(): string
    {
        return self::GROUP_MAP[$this->group];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'gtin' => 'GTIN',
            'group' => 'Бренд/Группа',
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
            'gtin' => [
                "type" => "string",
                "editable" => true
            ],
            'status' => [
                "type" => "array",
                "format" => "select",
                "items" => self::STATUS_MAP,
                "editable" => true
            ],
            'group' => [
                "type" => "array",
                "format" => "select",
                "items" => self::GROUP_MAP,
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
