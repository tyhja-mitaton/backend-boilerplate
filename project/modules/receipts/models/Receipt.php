<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\graylog\GrayLogger;
use app\components\helpers\MyHelper;
use app\components\interfaces\ReceiptRegionInterface;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\components\UniSender;
use app\extensions\dicr\fns\openapi\types\GetTicketResult;
use app\models\SystemParametr;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\fns\ReceiptFns;
use app\modules\receipts\models\fns\ReceiptMain;
use app\modules\receipts\models\fns\ReceiptProCheck;
use app\modules\users\models\User;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\Exception;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * This is the model class for table "receipt".
 *
 * @property int $id
 * @property string $created_at
 * @property string $buy_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property string $qr [varchar(255)]
 * @property string $status [varchar(10)]
 * @property string $status_at [datetime]
 * @property string $photos
 * @property string $reject_reason [varchar(255)]
 * @property string $checking_reason [varchar(255)]
 * @property string $hash [varchar(255)]
 * @property int $sum [bigint(20)]
 * @property int $tin [bigint(20)]
 * @property int $fdn [bigint(20)]
 * @property int $region [bigint(20)]
 * @property string $region_type [bigint(20)]
 * @property string $store [varchar(255)]
 * @property string $ip [varchar(255)]
 * @property string $frod [varchar(3)]
 * @property-read Profile $profile
 * @property string $frod_desc [varchar(255)]
 * @property int $dublicate_id [int(11)]
 * @property string $source [varchar(255)]
 * @property-read int $fakeId
 * @property-read array $photosWithLink
 * @property-read ActiveQuery|Prize $prizes
 * @property string $source_data
 * @property string $fns_data
 * @property string $fns_type
 * @property-read ReceiptProduct|ActiveQuery $products
 * @property string $delivery [varchar(3)]
 * @property string $fns [varchar(3)]
 * @property int $promotional_sum [bigint(20)]
 * @property int $promotional_count [int(11)]
 * @property string $product_names
 * @property-read ActiveQuery|ReceiptTin $receiptTin
 * @property-read string|mixed $retailAddress
 * @property-read null|mixed $retailName
 * @property string $city [varchar(255)]
 */
class Receipt extends ActiveRecord implements YesOrNoInterface, ReceiptRegionInterface
{
    use FirstOrCreate;

    public const STATUS_CHEKING = 'checking';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_MAP = [
        self::STATUS_CHEKING => 'На проверке',
        self::STATUS_APPROVED => 'Принят',
        self::STATUS_REJECTED => 'Отклонен',
    ];

    public const SOURCE_MANUAL = 'widget-qr-manual';
    public const SOURCE_SCAN = 'widget-qr-scan';

    public const SOURCE_MAP = [
        self::SOURCE_MANUAL => 'Ручной',
        self::SOURCE_SCAN => 'Сканер',
    ];

    public const FNS_TYPE_NONE = 'none';
    public const FNS_TYPE_FNS = 'fns';
    public const FNS_TYPE_PROCHECK = 'procheck';
    public const FNS_TYPE_LAVKA = 'lavka';

    public const FNS_TYPE_MAP = [
        self::FNS_TYPE_NONE => 'Не определен',
        self::FNS_TYPE_FNS => 'ФНС',
        self::FNS_TYPE_PROCHECK => 'ProverkaChecka',
        //self::FNS_TYPE_LAVKA => 'ЛавкаТех',
    ];

    public const FNS_ENABLE_TYPES = [
        self::FNS_TYPE_FNS,
//        self::FNS_TYPE_PROCHECK,
//        self::FNS_TYPE_LAVKA,
    ];

    public const FNS_TYPE_CLASSES = [
        self::FNS_TYPE_FNS => ReceiptFns::class,
        self::FNS_TYPE_PROCHECK => ReceiptProCheck::class,
        //self::FNS_TYPE_LAVKA => ReceiptLavka::class,
    ];

    public const REJECT_REASON_1 = 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.';
    public const REJECT_REASON_2 = 'Сумма покупки в чеке не соответствует правилам';
    public const REJECT_REASON_3 = 'В чеке недостаточно акционных товаров';
    public const REJECT_REASON_4 = 'Чек плохого качества';
    public const REJECT_REASON_5 = 'Дата покупки в чеке не соответствует правилам';
    public const REJECT_REASON_6 = 'В чеке нет акционного продукта';
    public const REJECT_REASON_7 = 'Чек уже зарегистрирован';
    public const REJECT_REASON_8 = 'Нет фото чека';
    public const REJECT_REASON_9 = 'Чек сфотографирован не полностью';
    public const REJECT_REASON_10 = 'Магазин не участвует в акции';
    public const REJECT_REASON_11 = 'Обратитесь в техническую поддержку';
    public const REJECT_REASON_12 = 'Регион не участвует в акции';
    public const REJECT_REASON_13 = 'Регион и ИНН вне списка';
    public const REJECT_REASON_14 = 'Магазин не Магнит';
    public const REJECT_REASON_15 = 'Пользователь не активен';
    public const REJECT_REASON_16 = 'Пользователю меньше 18 лет';
    public const REJECT_REASON_17 = 'Со времени покупки прошло больше времени чем указано в правилах';

    public const REJECT_REASON_MAP = [
        self::REJECT_REASON_1 => 'Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки.',
        self::REJECT_REASON_2 => 'Сумма покупки в чеке не соответствует правилам',
        self::REJECT_REASON_3 => 'В чеке недостаточно акционных товаров',
        self::REJECT_REASON_4 => 'Чек плохого качества',
        self::REJECT_REASON_5 => 'Дата покупки в чеке не соответствует правилам',
        self::REJECT_REASON_6 => 'В чеке нет акционного продукта',
        self::REJECT_REASON_7 => 'Чек уже зарегистрирован',
        self::REJECT_REASON_8 => 'Нет фото чека',
        self::REJECT_REASON_9 => 'Чек сфотографирован не полностью',
        self::REJECT_REASON_10 => 'Магазин не участвует в акции',
        self::REJECT_REASON_11 => 'Обратитесь в техническую поддержку',
        self::REJECT_REASON_12 => 'Регион не участвует в акции',
        self::REJECT_REASON_13 => 'Регион и ИНН вне списка',
        self::REJECT_REASON_14 => 'Магазин не Магнит',
        self::REJECT_REASON_15 => 'Пользователь не активен',
        self::REJECT_REASON_16 => 'Пользователю меньше 18 лет',
        self::REJECT_REASON_17 => 'Со времени покупки прошло больше времени чем указано в правилах',
    ];

    public $qr_gen;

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
        return 'receipt';
    }

    public function getFakeId(): int
    {
        return Yii::$app->params['receiptFakeIdStart'] + $this->id;
    }

    public function regionFind($address = null): ?int
    {
        $address = $address ?: $this->retailAddress;
        $region = null;

        if ($address) {
            $min = 0;
            $max = 1000;
            $regEx = explode(',', $address);
            $region = (int)preg_replace('/[^0-9]/', '', $regEx[0]);
            if (!($region >= $min && $region <= $max)) {
                $region = (int)preg_replace('/[^0-9]/', '', $regEx[1]);
            }
            if (!($region >= $min && $region <= $max)) {
                $region = (int)preg_replace('/[^0-9]/', '', $regEx[2]);
            }
            if (!($region >= $min && $region <= $max)) {
                try {
                    $dadataData = Yii::$app->dadata->client->suggest('address', $address);
                    if (ArrayHelper::keyExists(0, $dadataData)) {
                        $region = (int)(str_replace('00000000000', '', $dadataData[0]['data']['region_kladr_id']));
                    }
                } catch (\Exception $x) {
                    $region = null;
                }
            }
            if (!($region >= $min && $region <= $max)) {
                $operatorInn = $this->fnsField('operatorInn');
                if ($operatorInn) {
                    $region = (int)substr($operatorInn, 0, 2);
                    if (!($region >= $min && $region <= $max)) {
                        $region = (int)substr($operatorInn, 0, 3);
                    }
                }
            }
        }

        return $region;
    }

    public static function getFnsResult($model)
    {
        $file = Yii::getAlias('@app') . '/data/serialize/fns_data/' . $model->id . '.srz';
        if (file_exists($file)) {
            $v = @file_get_contents($file);
            if ($model->fns_type == Receipt::FNS_TYPE_FNS) {
                $fieldValue = unserialize($v, [GetTicketResult::class]);
                $result = property_exists($fieldValue, 'Ticket') && $fieldValue->Ticket ? $fieldValue->Ticket['content'] : [];
            } else {
                $result = unserialize($v);
            }
            if (is_array($result) && count($result)) {
                return $result;
            }
        }
        return false;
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

    public function beforeSave($insert): bool
    {
        if ($insert) {
            $this->status_at = MyHelper::now();
        }
        return parent::beforeSave($insert);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        if ($this->status == self::STATUS_APPROVED) {
            PrizeDistribution::addDigitalPrizeForProfile($this->profile_id, $this->id);
        }
    }

    public function getProfile(): ActiveQuery|Profile
    {
        return $this->hasOne(Profile::class, [
            'id' => 'profile_id',
        ]);
    }

    public function getReceiptTin(): ActiveQuery|ReceiptTin
    {
        return $this->hasOne(ReceiptTin::class, [
            'tin' => 'tin',
        ]);
    }

    /**
     * @throws Exception
     */
    public function updatePromotionalData(): bool
    {
        $promotionalProductSum = ReceiptProduct::find()
            ->select('SUM(`sum`)')
            ->andWhere(['receipt_id' => $this->id])
            ->andWhere(['black' => 'no'])
            ->createCommand()->queryScalar();
        $promotionalProductCount = ReceiptProduct::find()
            ->select('SUM(`quantity`)')
            ->andWhere(['receipt_id' => $this->id])
            ->andWhere(['black' => 'no'])
            ->createCommand()->queryScalar();
        $this->updateAttributes([
            'promotional_sum' => $promotionalProductSum,
            'promotional_count' => $promotionalProductCount,
        ]);
        return true;
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'buy_at' => 'Дата покупки',
            'profile_id' => 'Участник',
            'qr' => 'QR',
            'status' => 'Статус',
            'status_at' => 'Дата статуса',
            'photos' => 'Фото',
            'reject_reason' => 'Причина отклонения',
            'hash' => 'Фингерпринт',
            'delivery' => 'Доставка',
            'sum' => 'Сумма',
            'tin' => 'ИНН',
            'region' => 'Регион',
            'region_type' => 'Территория',
            'fdn' => 'ФДН',
            'store' => 'Магазин',
            'checking_reason' => 'Причина ручной проверки',
            'ip' => 'IP',
            'frod' => 'Фрод',
            'fns' => 'Проверка ФНС',
            'fns_data' => 'Ответ ФНС',
            'fns_type' => 'Сервис проверки',
            'products' => 'Продукты / товары',
            'product_names' => 'Продукты / товары',
            'frod_desc' => 'Описание фрода',
            'promotional_sum' => 'Сумма акционных',
            'promotional_count' => 'Кол-во акционных',
            'created_at' => 'Дата регистрации',
            'updated_at' => 'Дата изменения',
            'source' => 'Способ регистрации',
            'retail_name' => 'Магазин',
            'retail_address' => 'Адрес магазина',
            'qr_gen' => 'Cгенерированный чек',
            'city' => 'Город',
        ];
    }

    public function getRetailAddress()
    {
        return $this->fnsField('retailPlaceAddress');
    }

    public function getRetailName()
    {
        return $this->fnsField('retailPlace');
    }

    public function fnsField($field)
    {
        $fnsValue = self::getFnsResult($this);
        if (is_array($fnsValue) && array_key_exists('data', $fnsValue) && is_array($fnsValue['data']) && array_key_exists('json', $fnsValue['data']) && is_array($fnsValue['data']['json']) && array_key_exists($field, $fnsValue['data']['json']) && @strlen($fnsValue['data']['json'][$field]) > 0) {
            return $fnsValue['data']['json'][$field];
        }
        if (is_array($fnsValue) && array_key_exists($field, $fnsValue) && @strlen($fnsValue[$field]) > 0) {
            return $fnsValue[$field];
        }
        return null;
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
            "buy_at" => [
                "type" => "string",
                "format" => "date-time",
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
                        return Html::a($model->profile?->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile_id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            'product_names' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    $result = '';
                    foreach ($model->products as $product) {
                        /* @var $product ReceiptProduct */
                        $isPattern = (bool)$product->pattern;
                        $patternLink = $isPattern ? '<br>Птн:' . Html::a('(' . $product->pattern->id . ' ' . $product->pattern->groupName . ') ' . $product->pattern->name, Url::toRoute(['/receipts/pattern/view', 'id' => $product->pattern->id]), ['data-pjax' => 0]) : (!$export ? ' <span class="small_btn cr_up_iframe_show btn btn-default btn-sm" data-url="' . Url::to(['//receipts/pattern/create', 'iframe' => 'yes', 'name' => $product->name, 'p_like' => $product->name]) . '">Добавить паттерн</span>' : '');
                        $result .= Html::tag('small', $product->name . ' ' . (string)$product->gtin . ' | к:' . $product->quantity . 'шт. ц:' . round(($product->price) / 100, 2) . '₽ с:' . round(($product->sum) / 100, 2) . '₽' . $patternLink, ['style' => 'white-space: nowrap;' . ($isPattern ? 'color:' . ($product->black == 'yes' ? 'red' : 'green') : '')]) . Html::tag('br');
                    }
                    return Html::tag('div', $result, ['style' => 'max-height: 100px;overflow-y: scroll;padding: 0px;']);
                }
            ],
            'status' => [
                "type" => "array",
                "format" => "select",
                "items" => self::STATUS_MAP,
                "editable" => true
            ],
            'status_at' => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'reject_reason' => [
                "type" => "array",
                "format" => "select",
                "items" => self::REJECT_REASON_MAP,
                "editable" => true
            ],
            'checking_reason' => [
                "type" => "string",
            ],
            'fns' => [
                "type" => "array",
                "format" => "select",
                "customValue" => true,
                "items" => YesOrNoInterface::YESORNO_MAP,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return YesOrNoInterface::YESORNO_MAP[$model->fns] .
                        Html::tag('br') .
                        ($model->status != Receipt::STATUS_APPROVED ? Html::a('Проверить', Url::toRoute(['/receipts/manage/fns', 'id' => $model->id]), ['data-pjax' => 0]) : '');
                }
            ],
            'city' => [
                "type" => "string",
                "editable" => true
            ],
            "fns_data" => [
                "type" => "string",
                "format" => "data-unserialize-printr",
                "table" => false,
                "export" => false,
                "creatable" => false,
                "updatable" => false,
            ],
            "fns_type" => [
                "type" => "array",
                "format" => "select",
                "items" => self::FNS_TYPE_MAP,
                "editable" => true
            ],
            'delivery' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'qr' => [
                "type" => "string",
                "editable" => true
            ],
            'photos' => [
                "type" => "object",
                "format" => "photos",
                "method" => 'getPhotosWithLink'
            ],
            'qr_gen' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    $fnsValue = self::getFnsResult($model);
                    if (is_array($fnsValue) && array_key_exists('data', $fnsValue) && is_array($fnsValue['data']) && array_key_exists('json', $fnsValue['data']) && is_array($fnsValue['data']['json']) && array_key_exists('items', $fnsValue['data']['json'])) {
                        return Html::a('Посмотреть', ['manage/qr', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-primary fancybox-iframe',
                            'rel' => 'qr_gen_' . '-' . $model->id . '-img',
                        ]);
                    }
                    if (is_array($fnsValue) && array_key_exists('items', $fnsValue)) {
                        return Html::a('Посмотреть', ['manage/qr', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-primary fancybox-iframe',
                            'rel' => 'qr_gen_' . '-' . $model->id . '-img',
                        ]);
                    }
                    return '';
                },
                'exportable' => false,
                'importable' => false,
                'creatable' => false,
                'updatable' => false,
            ],
            'hash' => [
                "type" => "string",
            ],
            'region' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    if ($model->region) {
                        return $model->region . ' ' . (ArrayHelper::keyExists($model->region, ReceiptRegionInterface::REGION_MAP) ? ReceiptRegionInterface::REGION_MAP[$model->region] : '');
                    }
                    return $model->region;
                },
                "creatable" => false,
                "updatable" => false
            ],
            'region_type' => [
                "type" => "array",
                "format" => "select",
                "items" => self::REGION_TYPE_MAP,
            ],
            'retail_name' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model Receipt */
                    return $model->retailName;
                },
                "updatable" => false,
                "creatable" => false,
                "table" => false,
                "exportable" => false,
            ],
            'retail_address' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model Receipt */
                    return $model->retailAddress;
                },
                "updatable" => false,
                "creatable" => false,
                "table" => false,
                "exportable" => false,
            ],
            'source' => [
                "type" => "array",
                "format" => "select",
                "items" => self::SOURCE_MAP,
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
            'promotional_sum' => [
                "type" => "integer",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return round(($model->promotional_sum) / 100, 2) . '₽';
                },
                "creatable" => false,
                "updatable" => false
            ],
            'promotional_count' => [
                "type" => "integer",
                "creatable" => false,
                "updatable" => false
            ],
            'tin' => [
                "type" => "integer",
                "creatable" => false,
                "updatable" => false
            ],
            'fdn' => [
                "type" => "string",
            ],
            'store' => [
                "type" => "string",
            ],
            'ip' => [
                "type" => "string",
            ],
            'frod' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'frod_desc' => [
                "type" => "string",
            ],
            "updated_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }

    public function getPhotosWithLink(): array
    {
        $photos = [];
        if ($this->qr) {
            $chl = urlencode($this->qr);
            $photos = [
                'https://image-charts.com/chart?chs=200x200&cht=qr&chl=' . $chl . '&choe=UTF-8'
            ];
        }
        if ($this->photos) {
            $ps = Json::decode($this->photos);
            if ($ps) {
                foreach ($ps as $p) {
                    $photos[] = 'https://291030.selcdn.ru/backend_receipts/jaguar2/' . $p;
                }
            }
        }
        return $photos;
    }

    /**
     * @return ActiveQuery|Prize
     */
    public function getPrizes(): ActiveQuery|Prize
    {
        return $this->hasMany(Prize::class, ['receipt_id' => 'id']);
    }

    /**
     * @return ActiveQuery|ReceiptProduct
     */
    public function getProducts(): ActiveQuery|ReceiptProduct
    {
        return $this->hasMany(ReceiptProduct::class, ['receipt_id' => 'id'])->orderBy('receipt_product.pattern_id DESC');
    }

    public static function parseQR($qr): array
    {
        parse_str($qr, $explodeItems);
        foreach ($explodeItems as $explodeItemKey => $explodeItem) {
            $explodeItemNew = '';
            if ($explodeItemKey === 's') {
                $explodeItemNew = number_format((float)$explodeItem, 2, '.', '');
            } else {
                $zero = true;
                for ($i = 0, $iMax = strlen($explodeItem) - 1; $i <= $iMax; $i++) {
                    if ($explodeItem[$i] != '0' || !$zero) {
                        $zero = false;
                        $explodeItemNew .= $explodeItem[$i];
                    }
                }
            }
            $explodeItems[$explodeItemKey] = $explodeItemNew;
        }
        $date = substr($explodeItems['t'], 0, 4) . '-' . substr($explodeItems['t'], 4, 2) . '-' . substr($explodeItems['t'], 6, 2) . 'T' . substr($explodeItems['t'], 9, 2) . ':' . substr($explodeItems['t'], 11, 2) . ':00';
        $dateInQr = substr($explodeItems['t'], 0, 4) . substr($explodeItems['t'], 4, 2) . substr($explodeItems['t'], 6, 2) . 'T' . substr($explodeItems['t'], 9, 2) . substr($explodeItems['t'], 11, 2);
        $sum = str_replace('.', '', $explodeItems['s']);//($explodeItems['s'] * 100) + 0.1;
        $sumInQr = $explodeItems['s'];
        $fn = $explodeItems['fn'];
        $fiscalDocumentId = $explodeItems['i'];
        $fiscalSign = $explodeItems['fp'];
        $typeOperation = $explodeItems['n'];

        return [
            'qr' => 't=' . $dateInQr . '&s=' . $sumInQr . '&fn=' . $fn . '&i=' . $fiscalDocumentId . '&fp=' . $fiscalSign . '&n=' . $typeOperation,
            'dateQr' => $dateInQr,
            'sumQr' => $sumInQr,
            'date' => $date,
            'sum' => $sum,
            'fn' => $fn,
            'fiscalDocumentId' => $fiscalDocumentId,
            'fiscalSign' => $fiscalSign,
            'typeOperation' => $typeOperation,
            'explodeItems' => $explodeItems,
        ];
    }

    /**
     * @throws Exception
     * @throws GuzzleException
     */
    public function changeStatus($status, $reject_reason, $attributes = []): void
    {
        $fields = array_merge([
            'status' => $status,
            'status_at' => MyHelper::now(),
            'reject_reason' => $reject_reason,
        ], $attributes);
        $this->updateAttributes($fields);
        $this->saveHistory(ReceiptHistory::ACTION_STATUS, array_keys($fields));
        if ($this->profile && in_array($status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            $this->profile->sendTelegramMessage('receipt_' . $status);
            $this->sendReceiptStatusEmail($status);
        }

        if ($this->status == self::STATUS_APPROVED) {
            PrizeDistribution::addDigitalPrizeForProfile($this->profile_id, $this->id);
        }
    }

    /**
     * @throws GuzzleException
     */
    public function sendReceiptStatusEmail($status): bool
    {
        if ($status === self::STATUS_APPROVED) {
            UniSender::sendMail($this->profile->email, 'receiptApproved', [
                'ReceiptDateTime' => date('d.m.Y H:i:s', strtotime($this->created_at)),
            ]);
        } elseif ($status === self::STATUS_REJECTED && $this->reject_reason) {
            UniSender::sendMail($this->profile->email, 'receiptRejected', [
                'ReceiptNumber' => "12" . $this->fakeId,
                'ReceiptDateTime' => date('d.m.Y H:i:s', strtotime($this->created_at)),
                'Reason' => $this->reject_reason
            ]);
        }

        return true;
    }

    public function fixFnsType()
    {
        $param = SystemParametr::firstOrCreate(['parametr' => 'receiptFnsType']);
        $types = self::FNS_ENABLE_TYPES;
        $lastType = $param->value;
        $nextType = '';
        $countTypes = count($types) - 1;
        if ($countTypes === 0) {
            $nextType = $types[0];
        } else {
            foreach ($types as $typeKey => $type) {
                if (($lastType == $type && $countTypes == $typeKey)) {
                    $nextType = $types[0];
                    break;
                }

                if ($lastType == $type) {
                    $nextType = $types[$typeKey + 1];
                    break;
                }
            }
        }
        $param->value = $nextType;
        $param->save();
        $this->updateAttributes(['fns_type' => $nextType]);
    }

    /**
     * @return string
     */
    public function getFnsClassName()
    {
        if ($this->fns_type == Receipt::FNS_TYPE_NONE || empty($this->fns_type)) {
            $this->fixFnsType();
        }
        return Receipt::FNS_TYPE_CLASSES[$this->fns_type];
    }

    public function checkFns()
    {
        /* @var $receipt ReceiptMain */
        $receipt = $this->getFnsClassName()::findOne($this->id);
        $receipt->check();
    }

    public function saveHistory($action, $attrs = []): bool
    {
        if ($this->id) {
            $history = new ReceiptHistory();
            if (!Yii::$app->request->isConsoleRequest) {
                $user = User::findOne(\Yii::$app->user->id);
                $history->user_id = $user?->id;
            }
            $history->receipt_id = $this->id;
            $history->profile_id = $this->profile_id;
            $history->action = $action;
            $data = [];
            $fields = count($attrs) ? $attrs : $this->attributes();
            foreach ($fields as $field) {
                if ($this->getOldAttribute($field) != $this->{$field} || count($attrs)) {
                    $data[$field] = [
                        'before' => $this->getOldAttribute($field),
                        'after' => $this->{$field}
                    ];
                }
            }
            $history->data = Json::encode($data);
            return $history->save();
        }
        return false;
    }

    /**
     * @param string $message
     * @param Receipt $receipt
     * @param bool $telegramBot
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public static function sendLog(string $message, Receipt $receipt, bool $telegramBot = false): void
    {
        $params = [
            'profile' => $receipt->profile_id,
            'receipt' => $receipt->id,
            'status_check' => $receipt->status,
            'reject_reason' => $receipt->reject_reason,
            'telegram_bot' => $telegramBot
        ];

        if (($user = Yii::$app->get('user', false)) && ($identity = $user->getIdentity(false))) {
            if ($identity instanceof User) {
                $params['user'] = $identity->id;
            }
        }

        GrayLogger::action($message, '', $params, 'SaveReceipt');
    }
}
