<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use app\modules\profiles\models\Profile;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "receipt".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property int $sum [bigint(20)]
 * @property-read Profile $profile
 * @property int $receipt_id [int(11)]
 * @property string $promotional [varchar(3)]
 * @property string $name [varchar(255)]
 * @property string $price [varchar(255)]
 * @property int $quantity [int(11)]
 * @property int $payment_type [int(11)]
 * @property-read Receipt|ActiveQuery $receipt
 * @property string $data
 * @property int $pattern_id [int(11)]
 * @property string $black [varchar(3)]
 * @property-read ActiveQuery|ReceiptPattern $pattern
 * @property-read null|ReceiptGtin $gtinModel
 * @property string $gtin [varchar(255)]
 */
class ReceiptProduct extends ActiveRecord implements YesOrNoInterface
{
    use Search;
    use FirstOrCreate;

    public const STATUS_CHEKING = 'checking';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_MAP = [
        self::STATUS_CHEKING => 'На проверке',
        self::STATUS_APPROVED => 'Принят',
        self::STATUS_REJECTED => 'Отклонен',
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
        return 'receipt_product';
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

    public function getProfile(): ActiveQuery|Profile
    {
        return $this->hasOne(Profile::class, [
            'id' => 'profile_id',
        ]);
    }

    public function getPattern(): ActiveQuery|ReceiptPattern
    {
        return $this->hasOne(ReceiptPattern::class, [
            'id' => 'pattern_id',
        ]);
    }

    public function getGtinModel(): ReceiptGTin|null
    {
        if (empty($this->gtin)) {
            return null;
        }
        $model = ReceiptGTin::find()->where(['like', 'gtin', $this->gtin])->one();
        /** @var ReceiptGTin $model */
        return $model;
    }

    public function getReceipt(): ActiveQuery|Receipt
    {
        return $this->hasOne(Receipt::class, [
            'id' => 'receipt_id',
        ]);
    }

    /**
     * @throws Exception
     */
    public function patternCheck(ReceiptPattern $pattern, $type = 'promotional')
    {
        $check = true;
        $checkAther = true;
        if ($pattern->p_like){
            $pLikes = explode('|', $pattern->p_like);
            foreach ($pLikes as $pLike){
                $checkWord = strripos(mb_strtolower(trim($this->name.' '. $this->gtin)), mb_strtolower(trim($pLike)));
                if ($checkWord === false){
                    $check = false;
                    $checkAther = false;
                    break;
                }
            }
        }
        if ($checkAther && $pattern->p_notlike){
            $pNotLikes = explode('|', $pattern->p_notlike);
            foreach ($pNotLikes as $pNotLike){
                $checkWord = strripos(mb_strtolower(trim($this->name.' '. $this->gtin)), mb_strtolower(trim($pNotLike)));
                if ($checkWord !== false){
                    $check = false;
                    $checkAther = false;
                    break;
                }
            }
        }
        if ($checkAther && $pattern->p_price_from && $this->price < $pattern->p_price_from) {
            $check = false;
            $checkAther = false;
        }
        if ($checkAther && $pattern->p_price_to && $this->price > $pattern->p_price_to) {
            $check = false;
        }
        if (!$pattern->p_like && !$pattern->p_notlike && !$pattern->p_price_from && !$pattern->p_price_to){
            $check = false;
        }
        $change = false;
        if ($check !== false) {
            $this->updateAttributes([
                $type => 'yes',
                'pattern_id' => $pattern->id
            ]);
            $change = true;
        }elseif($this->{$type} == 'yes' && $this->pattern_id === $pattern->id){
            $this->updateAttributes([
                $type => 'no',
                'pattern_id' => null
            ]);
            $change = true;
        }
        if ($change){
            $this->receipt->updatePromotionalData();
        }
        return $check;
    }

    /**
     * @throws Exception
     */
    public function gtinCheck(ReceiptGTin $gtin, $type = 'promotional')
    {
        $check = true;
        if ($gtin->gtin){
            $checkWord = strripos(mb_strtolower(@trim($this->gtin)), mb_strtolower(@trim($gtin->gtin)));
            if ($checkWord === false){
                $check = false;
            }
        }
        $change = false;
        if ($check !== false) {
            $this->updateAttributes([
                $type => 'yes',
            ]);
            $change = true;
        }
        if ($change){
            $this->receipt->updatePromotionalData();
        }
        return $check;
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Участник',
            'receipt_id' => 'Чек',
            'promotional' => 'Паттерн (белый)',
            'black' => 'Паттерн (черный)',
            'pattern_id' => 'Паттерн',
            'price' => 'Цена',
            'quantity' => 'Количество',
            'sum' => 'Сумма',
            'name' => 'Название',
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
            'profile_id' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'email' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return Html::a($model->profile->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile->id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            'receipt_id' => [
                "type" => "integer",
                "format" => "relation",
                "relationData" => [
                    "className" => Receipt::class,
                    "table" => "receipt",
                    "searchFields" => [
                        'id' => '='
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->receipt ? Html::a($model->receipt->id, Url::toRoute(['/receipts/manage/view', 'id' => $model->receipt->id]), ['data-pjax' => 0]) : null;
                    }
                ],
            ],
            'name' => [
                "type" => "string",
            ],
            'pattern_id' => [
                "type" => "integer",
                "format" => "relation",
                "relationData" => [
                    "className" => ReceiptPattern::class,
                    "table" => "pattern",
                    "searchFields" => [
                        'id' => '=', 'pattern' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->pattern ? Html::a($model->pattern->name, Url::toRoute(['/receipts/pattern/view', 'id' => $model->pattern->id]), ['data-pjax' => 0]) : null;
                    }
                ],
            ],
            'promotional' => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            'black' => [
                "type" => "array",
                "format" => "select",
                "items" => self::YESORNO_MAP,
            ],
            'quantity' => [
                "type" => "integer",
                "creatable" => false,
                "updatable" => false
            ],
            'price' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return round(($model->price) / 100, 2) . '₽';
                },
                "creatable" => false,
                "updatable" => false
            ],
            'sum' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return round(($model->sum) / 100, 2) . '₽';
                },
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
