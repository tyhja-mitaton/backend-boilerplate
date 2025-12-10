<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\DeveloperTG;
use app\components\graylog\GrayLogger;
use app\components\helpers\MyHelper;
use app\components\interfaces\ReceiptRegionInterface;
use app\components\interfaces\YesOrNoInterface;
use app\components\telegram\messages\AddScreen;
use app\components\telegram\messages\AgreeOtherWelcome;
use app\components\telegram\messages\MaxReceiptsPerDay;
use app\components\telegram\messages\PrizeNotification;
use app\components\telegram\messages\ReceiptFinish;
use app\components\telegram\messages\ReceiptPhotoBad;
use app\components\telegram\messages\Suspended1day;
use app\components\telegram\messages\SuspendedTillValidation;
use app\components\traits\FirstOrCreate;
use app\components\UniSender;
use app\extensions\dicr\fns\openapi\types\GetTicketResult;
use app\models\SystemParametr;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\api\WidgetReceipt;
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
use yii\imagine\Image;
use yii\log\Logger;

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

    public const FILE_PATH = '@app/html/uploads/receipt/';

    public const SUSPENDED_1DAY = 1;
    public const SUSPENDED_TILL_VALIDATION = 2;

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
            'phone' => 'Телефон',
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
            'receipt_number' => 'Номер чека',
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
            'phone' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'phone' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return Html::a($model->profile?->phone, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile_id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            'receipt_number' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    $file = $model->getFnsDataFile();
                    if (file_exists($file)) {
                        $fnsData = file_get_contents($file);
                        /** @var GetTicketResult $fnsResult */
                        $fnsResult = unserialize($fnsData, [GetTicketResult::class]);
                        return $fnsResult?->Ticket['content']['requestNumber'] ?? null;
                    }
                    return null;
                }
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
                        $isGtin = (bool)$product->gtinModel;
                        $patternLink = $isPattern
                            ? '<br>Птн:' . Html::a('(' . $product->pattern->id . ' ' . $product->pattern->groupName . ') ' . $product->pattern->name, Url::toRoute(['/receipts/pattern/view', 'id' => $product->pattern->id]), ['data-pjax' => 0])
                            : (!$export
                                ? ' <span class="small_btn cr_up_iframe_show btn btn-default btn-sm" data-url="' . Url::to(['//receipts/pattern/create', 'iframe' => 'yes', 'name' => $product->name, 'p_like' => $product->name]) . '">Добавить паттерн</span>'
                                : '');
                        $gtin = $isGtin ? '<a href="' . Url::toRoute(['/receipts/gtin/view', 'id' => $product->gtinModel->id]) . '">' . $product->gtin . '</a>' : $product->gtin;
                        $result .= Html::tag('small', $product->name . ' ' . $gtin . ' | к:' . $product->quantity . 'шт. ц:' . round(($product->price) / 100, 2) . '₽ с:' . round(($product->sum) / 100, 2) . '₽' . $patternLink, ['style' => 'white-space: nowrap;' . ($isPattern || $isGtin ? 'color:' . ($product->black == 'yes' ? 'red' : 'green') : '')]) . Html::tag('br');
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
                        return ArrayHelper::keyExists($model->region, ReceiptRegionInterface::ALL_REGION_NAMES) ? ReceiptRegionInterface::ALL_REGION_NAMES[$model->region] . ' (' . $model->region . ')' : $model->region;
                    }
                    return "";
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
                    $sum = ReceiptProduct::find()
                        ->select('SUM(`sum`)')
                        ->joinWith('pattern pattern')
                        ->where(['not', ['pattern.group' => null]])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($sum) ? '0' : round(($sum) / 100, 2)) . ' ₽';
                },
                "creatable" => false,
                "updatable" => false
            ],
            'promotional_count' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    $quantity = ReceiptProduct::find()
                        ->select('SUM(`quantity`)')
                        ->joinWith('pattern pattern')
                        ->where(['not', ['pattern.group' => null]])
                        ->andWhere(['receipt_id' => $model->id])
                        ->scalar();
                    return (empty($quantity) ? '0' : $quantity) . ' шт.';
                },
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
            $this->profile->sendTelegramMessage('app\components\telegram\messages\Receipt' . ucfirst($status));
//            $this->sendReceiptStatusEmail($status);
        }

        $telegram = new Telegram();
        $telegram->profile = $this->profile;

        if ($this->status == self::STATUS_APPROVED && !Prize::find()->where(['receipt_id' => $this->id, 'status' => Prize::STATUS_APPROVED])->exists()) {
            if (Prize::find()->where(['profile_id' => $this->profile_id, 'category' => Prize::CATEGORY_GUARANTEED, 'status' => Prize::STATUS_APPROVED])->count() < 3) {
                $prize = new Prize();
                $prize->profile_id = $this->profile_id;
                $prize->receipt_id = $this->id;
                $prize->type = Prize::TYPE_COUPON;
                $prize->category = Prize::CATEGORY_GUARANTEED;
                $prize->status = Prize::STATUS_APPROVED;
                $prize->data = Prize::TYPE_MAP[$prize->type];
                if ($prize->save(false)) {
                    (new PrizeNotification($telegram))->execute($prize->id);
                }
            }
        }

        if ($this->status == self::STATUS_APPROVED
            && Receipt::find()->where(['profile_id' => $this->profile_id, 'status' => self::STATUS_APPROVED])->count() == 1
            && empty($this->profile->avatar)
        ) {
            (new AddScreen($telegram))->execute();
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

    public static function saveModel(bool $isBot, string|null $qr = null, Profile|null $profile = null, string $source = self::SOURCE_SCAN, $image = null, $newReceipt = true): array|\yii\db\ActiveRecord|Receipt|null
    {
        if($isBot) {
            return self::saveForBot($qr, $profile, $source, $image, $newReceipt);
        } else {
            return self::saveForApi();
        }
    }

    private static function saveForBot(string|null $qr = null, Profile|null $profile = null, string $source = self::SOURCE_SCAN, $image = null, $newReceipt = true): array|\yii\db\ActiveRecord|Receipt|null
    {
        $lastFingerprint = null;
        if ($profile->fingerprint) {
            $fingerprints = explode(',', $profile->fingerprint);
            $lastFingerprint = end($fingerprints);
        }
        if ($newReceipt) {
            $receipt = new self();
            $receipt->load([
                'profile_id' => $profile->id,
                'source' => $source,
                'hash' => $lastFingerprint,
                'ip' => Yii::$app->request->userIP,
            ], '');
        } else {
            $receipt = self::find()->where(['profile_id' => $profile->id])->orderBy('id DESC')->one();
            if (!$receipt) {
                $receipt = new self();
                $receipt->load([
                    'profile_id' => $profile->id,
                    'source' => $source,
                    'hash' => $lastFingerprint,
                    'ip' => Yii::$app->request->userIP,
                ], '');
            }
        }
        if ($image) {
            $images = [$image];
            if (!empty($receipt->photos)) {
                $photos = Json::decode($receipt->photos);
                if ($photos) {
                    $images = array_merge($photos, $images);
                }
            }
            $receipt->photos = Json::encode($images);
        }
        if ($qr) {
            $parseQR = self::parseQR($qr);
            $receipt->qr = $parseQR['qr'];
            $existReceiptQr = self::find()->andWhere(['qr' => $receipt->qr])->one();
            if ($existReceiptQr && ($receipt->isNewRecord || (!$receipt->isNewRecord && $existReceiptQr->id != $receipt->id))) {
                $receipt->save(false);
                $receipt->changeStatus(self::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                    'dublicate_id' => $existReceiptQr->id,
                ]);
            }
        }
        $receipt->save(false);
        if ($receipt->status == self::STATUS_REJECTED) {
            Receipt::sendLog('Save receipt - The receipt was rejected.', $receipt, true);
        } elseif ($receipt->status == Receipt::STATUS_APPROVED) {
            Receipt::sendLog('Save receipt - The receipt has been successfully registered.', $receipt, true);
        } else {
            Receipt::sendLog('Save receipt - The receipt has been accepted for processing.', $receipt, true);
        }
        return $receipt;
    }

    private static function saveForApi()
    {
        $model = new WidgetReceipt();
        $post = Yii::$app->request->post();
        $model->load($post, '');
        $profile = Profile::findOne(['promocode' => $model->userUuid]);
        $isTelegram = false;
        $telegram = null;

        if (!$profile) {
            $profile = Profile::findOne(['telegram_id' => $model->userUuid]);
            if (!$profile) {
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Пользователь не найден'];
            } else {
                $isTelegram = true;
                $telegram = new Telegram();
                $telegram->profile = $profile;
            }
        }
        if ($isTelegram) {
            $isWrongInRowExceeded = self::isWrongInRowExceeded($profile);
            if(!empty($isWrongInRowExceeded)) {
                if($isWrongInRowExceeded == self::SUSPENDED_1DAY) {
                    (new Suspended1day($telegram))->execute();
                } else {
                    (new SuspendedTillValidation($telegram))->execute();
                }
                return true;
            }
        }
        $dateStart = Param::getParam('promoStartDateTime');
        $dateEnd = Param::getParam('promoFinishDateTime');
        //Акция завершена
        if (time() < strtotime($dateStart) || time() > strtotime($dateEnd)) {
            Yii::$app->response->setStatusCode(422);
            return ['userFacingMessage' => 'Акция завершена!'];
        }
        if ($profile->status !== Profile::STATUS_ACTIVE) {
            Yii::$app->response->setStatusCode(422);
            return [
                'userFacingMessage' => 'Регистрация чеков недоступна.',
                'code' => 'blocked'
            ];
        }

        try {
            $meta = Json::decode($model->meta);
        } catch (\Exception $e) {
            Yii::$app->response->setStatusCode(422);
            return [
                'userFacingMessage' => 'Неверный формат данных.',
                'code' => 'bad_meta'
            ];
        }

        $hash = null;
        if (is_array($meta) && ArrayHelper::keyExists('hash', $meta) && $meta['hash'] != '') {
            $hash = $meta['hash'];
            $hash = $profile->generateFingerprint($hash);
            if (!$profile->fingerprint) {
                $profile->updateAttributes([
                    'fingerprint' => $hash,
                ]);
            } else {
                $hashs = explode(',', $profile->fingerprint);
                if (!in_array($hash, $hashs, true)) {
                    $hashs[] = $hash;
                }

                $profile->updateAttributes([
                    'fingerprint' => trim(implode(',', $hashs), ",")
                ]);
            }
        }

        $model->profile_id = $profile->id;
        $model->hash = $hash;
        $model->source_data = Json::encode($post);
        $model->qr = $model->qrAsString;

        $images = [];
        if (ArrayHelper::keyExists('photos', $_FILES) && is_array($photos = $_FILES['photos']) && isset($photos['name'])) {
            if(is_array($photos['name'])) {
                foreach ($photos['name'] as $key => $file) {
                    self::processPhoto(false, $photos, $key, $images);
                }
            }

            $model->photos = Json::encode($images);

            if (strlen($model->photos) < 10 && !$model->qr) {
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '103'];
            }

            foreach ($images as $img) {
                $qrInfo = MyHelper::BarcodeProcess(Url::home(true) . 'uploads/receipt/' . $img);

                if (strlen($qrInfo) > 60) {
                    $qrInfo = str_replace('&amp;', '&', $qrInfo);
                    $model->qr = $qrInfo;
                    break;
                }
            }
        }
        $buy_at = false;
        if ($model->qr && strlen($model->qr) >= 2) {
            try {
                $parseQR = Receipt::parseQR($model->qr);
            } catch (\Exception $e) {
                $model->updateAttributes([
                    'status' => Receipt::STATUS_CHEKING,
                    'checking_reason' => 'Не удалось распознать QR',
                ]);
                if ($isTelegram && !in_array($model->status, [Receipt::STATUS_REJECTED, Receipt::STATUS_APPROVED])) {
                    (new ReceiptFinish($telegram))->execute();
                }
                return [
                    'uuid' => $model->fakeId,
                    'status' => 'success',
                    'result' => [
                        'approved' => NULL,
                    ],
                ];
            }
            $buy_at = date('Y-m-d H:i:s', strtotime($parseQR['date']));
            $model->load(['qr' => $parseQR['qr'], 'sum' => $parseQR['sum'], 'buy_at' => $buy_at], '');
            $existReceiptQr = Receipt::find()->andWhere(['qr' => $model->qr])->one();

            if ($existReceiptQr) {
                $model->save(false);
                $model->changeStatus(Receipt::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                    'dublicate_id' => $existReceiptQr->id,
                ]);
                //Возвращаем ошибку если чек был зареган ранее
                Receipt::sendLog('Save receipt - The receipt was rejected.', $model);
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Чек уже зарегистрирован.'];
            }
        }

        if (($maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY])) && !empty($maxReceiptPerDay->value)) {
            $countReceipts = Receipt::find()
                ->andWhere(['profile_id' => $profile->id])
                ->andWhere(['!=', 'status', Receipt::STATUS_REJECTED])
                ->andWhere('created_at BETWEEN :date AND :date2', [
                    ':date' => date('Y-m-d') . ' 00:00:00',
                    ':date2' => date('Y-m-d') . ' 23:59:59',
                ])->count();

            if ($countReceipts >= $maxReceiptPerDay->value) {
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Можно зарегистрировать не более ' . $maxReceiptPerDay->value
                    . ' (' . \Yii::$app->i18n->format("{count, spellout,%spellout-cardinal-neuter-genitive}", ['count' => $maxReceiptPerDay->value], 'ru_RU')
                    . ') чеков за сутки.'];
            }
        }

        $model->ip = Yii::$app->request->userIP;

        $model->save(false);

        try {
            $model->checkFns();
            $model->refresh();
        } catch (\Exception $e) {
            $model->changeStatus(
                Receipt::STATUS_REJECTED,
                "Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки."
            );
            Yii::$app->log->logger->log($e->getMessage() . "\n" . $e->getFile() . "\n" . $e->getTraceAsString(), Logger::LEVEL_ERROR, "FNS");
        }

        Yii::$app->response->setStatusCode(200);
        if ($model->status == Receipt::STATUS_REJECTED) {
            Receipt::sendLog('Save receipt - The receipt was rejected.', $model);
        } else {
            Receipt::sendLog('Save receipt - The receipt has been successfully registered.', $model);
        }
        if ($isTelegram && !in_array($model->status, [Receipt::STATUS_REJECTED, Receipt::STATUS_APPROVED])) {
            (new ReceiptFinish($telegram))->execute();
        }
        return [
            'uuid' => $model->fakeId,
            'status' => 'success',
            'result' => [
                'approved' => NULL,
            ],
        ];
    }

    public static function processPhoto(bool $isBot, array $photos = [], $key = null, array &$images = [],
                                        Telegram|null $telegram = null, $result = [], Profile|null $profile = null,
                                        bool $newReceipt = true, DeveloperTG|null $devTg = null)
    {
        $tg_file = $isBot ? 'https://api.telegram.org/file/bot' . $telegram->apiKey . '/' . $result['file_path'] :
            $photos['name'][$key];
        $infoExtension = pathinfo($tg_file, PATHINFO_EXTENSION);
        $photoSize = $result['file_size'] ?? null;
        $isInArray = \app\extensions\dicr\helper\ArrayHelper::isIn(mb_strtolower($infoExtension), ['jpg', 'jpeg', 'png', 'gif']);
        $condition = $isBot ? $isInArray && !empty($photoSize) && $photoSize <= 10 * 1024 * 1024 : $isInArray;
        $filename = substr(md5((!$isBot ? $tg_file : '') . microtime()), 0, 28) . '.' . $infoExtension; //27
        $filePath = Yii::getAlias(self::FILE_PATH) . $filename;
        if($isBot) {
                if ($condition) {
                    if (!$profile->isAgreeOtherAndRulesYes()) {
                        (new AgreeOtherWelcome($telegram))->execute();
                        return true;
                    }
                    if (!$newReceipt && self::isMaxReceiptPerDay($profile)) {
                        (new MaxReceiptsPerDay($telegram))->execute();
                        return true;
                    }
                    @copy($tg_file, $filePath);
                    /*Отправить в АПМ*/
                    if (file_exists($filePath)) {
                        chmod($filePath, 0777);
                        $qrFile = null;
                        try {
                            $qrInfo = MyHelper::BarcodeProcess(Url::home(true) . 'uploads/receipt/' . $filename);
                            if (strlen($qrInfo) > 60) {
                                $qrFile = str_replace('&amp;', '&', $qrInfo);
                            }
                        } catch (\Throwable $e) {
                            Yii::$app->errorHandler->logException($e);
                        }
                        $saveReceipt = Receipt::saveModel(true, $qrFile, $profile,  Receipt::SOURCE_MANUAL, $filename, $newReceipt);
                        $devTg->sendMessage($saveReceipt->status);
                        if (!in_array($saveReceipt->status, [Receipt::STATUS_APPROVED, Receipt::STATUS_REJECTED])) {
                            return (new ReceiptFinish($telegram))->execute();
                        }
                        return true;
                    } else {
                        return (new ReceiptPhotoBad($telegram))->execute();
                    }
                } else {
                    return (new ReceiptPhotoBad($telegram))->execute();
                }
        } else {
            if ($condition) {
                if (!$photos['tmp_name'][$key]) {
                    Yii::$app->response->setStatusCode(422);
                    return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '101'];
                }
                try {
                    $image = fopen($photos['tmp_name'][$key], 'rb');
                    Image::resize($image, 1920, 1920)
                        ->save($filePath);
                } catch (\Throwable $e) {
                    Yii::$app->response->setStatusCode(201);
                    Yii::error([$e->getCode(), $e->getMessage(), $e->getFile(), $e->getTraceAsString()]);
                    Yii::$app->response->setStatusCode(422);
                    return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '102'];
                }

                $images[] =  $filename;
            }
            return false;
        }
    }

    /**
     * @param Profile $profile
     * @return bool
     */
    public static function isMaxReceiptPerDay(Profile $profile): bool
    {
        if (($maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY])) && !empty($maxReceiptPerDay->value)) {
            $countReceipts = Receipt::find()
                ->andWhere(['profile_id' => $profile->id])
                ->andWhere(['!=', 'status', Receipt::STATUS_REJECTED])
                ->andWhere('created_at BETWEEN :date AND :date2', [
                    ':date' => date('Y-m-d') . ' 00:00:00',
                    ':date2' => date('Y-m-d') . ' 23:59:59',
                ])->count();

            return $countReceipts >= $maxReceiptPerDay->value;
        }
        return false;
    }

    public static function isWrongInRowExceeded(Profile $profile): int
    {
        $statuses = Receipt::find()->select('status')->andWhere(['profile_id' => $profile->id])
            ->andWhere(['!=', 'status', self::STATUS_CHEKING])
            ->orderBy(['id' => SORT_DESC])->limit(30)->column();

        if(count($statuses) < Suspended1day::RECEIPT_LIMIT) {
            return 0;
        }
        $lastFiveStatuses = array_slice($statuses, 0, Suspended1day::RECEIPT_LIMIT);
        if(!in_array(self::STATUS_APPROVED, $lastFiveStatuses)) {
            $profile->updateCounters(['suspended_count' => 1]);
            return self::SUSPENDED_1DAY;
        } elseif(count($statuses) == SuspendedTillValidation::RECEIPT_LIMIT && !in_array(self::STATUS_APPROVED, $statuses)) {
            $profile->updateCounters(['suspended_count' => 1]);
            return self::SUSPENDED_TILL_VALIDATION;
        } else {
            return 0;
        }
    }

    /**
     * @return string
     */
    public function getFnsDataFile()
    {
        return Yii::getAlias('@app') . '/data/serialize/fns_data/' . $this->id . '.srz';
    }
}
