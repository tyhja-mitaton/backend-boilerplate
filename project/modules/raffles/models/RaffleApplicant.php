<?php

namespace app\modules\raffles\models;

use app\components\ActiveRecord;
use app\components\traits\Search;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use Exception;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\Command;
use yii\db\DataReader;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * This is the model class for table "profile".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property int $receipt_id [int(11)]
 * @property int $number [int(11)]
 * @property-read ActiveQuery|Prize $prize
 * @property-read Receipt|ActiveQuery $receipt
 * @property-read Profile|ActiveQuery $profile
 * @property int $raffle_id [int(11)]
 * @property int $prize_number [int(11)]
 * @property string $type [varchar(50)]
 * @property string $win [varchar(3)]
 * @property int $prize_id [int(11)]
 */
class RaffleApplicant extends ActiveRecord
{
    use Search;

    public const STATUS_MAP = [
        -1 => 'Ошибка',
        0 => 'Успешно'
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
        return 'raffle_applicant';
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
            'phone' => 'Телефон',
            'balance' => 'Баланс',
            'profile_id' => 'Участник',
            'receipt_id' => 'Чек',
            'prize_id' => 'Приз',
            'client_id' => 'PayoutID',
            'data' => 'Ответ',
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

    public function getProfile(): ActiveQuery|Profile
    {
        return $this->hasOne(Profile::class, [
            'id' => 'profile_id',
        ]);
    }

    public function getReceipt(): ActiveQuery|Receipt
    {
        return $this->hasOne(Receipt::class, [
            'id' => 'receipt_id',
        ]);
    }

    public function getPrize(): ActiveQuery|Prize
    {
        return $this->hasOne(Prize::class, [
            'id' => 'prize_id',
        ]);
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param null[] $limits
     * @param bool $count
     * @param null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws \yii\db\Exception
     */
    public function search(array $params, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        return self::genSearch($this, $params, $limits, $count, $relations);
    }
}
