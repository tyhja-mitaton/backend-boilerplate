<?php

namespace app\modules\prizes\models;

use app\components\ActiveRecord;
use app\components\helpers\MyHelper;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\extensions\dicr\fns\openapi\types\GetTicketResult;
use app\modules\mails\models\Mail;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "prize".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property int $raffle_id [int(11)]
 * @property string $status [varchar(10)]
 * @property string $status_at [datetime]
 * @property string $reject_reason [varchar(255)]
 * @property-read Profile $profile
 * @property int $receipt_id [int(11)]
 * @property string $type [varchar(20)]
 * @property string $code [varchar(100)]
 * @property string $data
 * @property string $use [varchar(3)]
 * @property string $use_at [datetime]
 * @property string $alert [varchar(3)]
 * @property string $alert_at [datetime]
 * @property-read Receipt|ActiveQuery $receipt
 * @property-read ActiveQuery|Mail $mail
 * @property int $mail_id [int(11)]
 * @property string $category [varchar(20)]
 * @property string $push [enum('yes', 'no')]
 * @property string $stage [string(20)]
 * @property string $file [string(1000)]
 */
class Prize extends ActiveRecord implements YesOrNoInterface
{
    use FirstOrCreate;

    const TYPE_DIGITAL = 1;
    const TYPE_CERT_MAGNIT_1000 = 2;
    const TYPE_CERT_MAGNIT_2000 = 3;
    const TYPE_CERT_MVIDEO_3500 = 4;
    const TYPE_CERT_MVIDEO_15000 = 5;
    const TYPE_CERT_MVIDEO_250000 = 6;
    const TYPE_SPECIAL_PRIZE = 7;
    const TYPE_MAIN_PRIZE = 8;
    const TYPE_GAME_PRIZE = 9;

    public const STATUS_NONE = 'none';
    public const STATUS_CHECKING = 'checking';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUS_MAP = [
        self::STATUS_NONE => 'Не выдан',
        self::STATUS_CHECKING => 'На проверке',
        self::STATUS_APPROVED => 'Принят',
        self::STATUS_REJECTED => 'Отклонен',
    ];

    public const CATEGORY_GUARANTEED = 'guaranteed';
    public const CATEGORY_DAY = 'day';
    public const CATEGORY_WEEK = 'week';
    public const CATEGORY_MONTH = 'month';
    public const CATEGORY_SPEC = 'spec';
    public const CATEGORY_MAIN = 'main';
    public const CATEGORY_GAME = 'game';

    public const CATEGORY_MAP = [
        self::CATEGORY_GUARANTEED => 'Гарантированный',
        //self::CATEGORY_DAY => 'Ежедневный',
        self::CATEGORY_WEEK => 'Еженедельный',
        self::CATEGORY_SPEC => 'Специальный',
        self::CATEGORY_GAME => 'Игровой',
        self::CATEGORY_MAIN => 'Главный',
        self::CATEGORY_MONTH => 'Ежемесячный',
    ];

    public const CATEGORY_MAP_TELEGRAM_BOT = [
        self::CATEGORY_GUARANTEED => 'Гарантированный',
        //self::CATEGORY_DAY => 'Ежедневный',
        self::CATEGORY_WEEK => 'Еженедельного',
        self::CATEGORY_SPEC => 'Специального',
        self::CATEGORY_GAME => 'Специального',
        self::CATEGORY_MAIN => 'Главного',
        self::CATEGORY_MONTH => 'Ежемесячного',
    ];

    public const CATEGORY_TYPES = [
        self::CATEGORY_GUARANTEED,
        self::CATEGORY_MAIN,
        self::CATEGORY_WEEK,
        self::CATEGORY_SPEC,
        self::CATEGORY_MONTH,
        self::CATEGORY_GAME,
    ];

    public const TYPE_MAP = [
        self::TYPE_DIGITAL => 'Диджитал-подарок.',
        self::TYPE_CERT_MAGNIT_1000 => 'Сертификат «Магнит» номиналом 1000р.',
        self::TYPE_CERT_MAGNIT_2000 => 'Сертификаты «Магнит» общим номиналом 2000р.',
        self::TYPE_CERT_MVIDEO_3500 => 'Сертификат «М.Видео» на покупку Портативной колонки номиналом 3500р.',
        self::TYPE_CERT_MVIDEO_15000 => 'Сертификат «М.Видео» на покупку Пати-колонки номиналом 15000р.',
        self::TYPE_CERT_MVIDEO_250000 => 'Сертификат «М.Видео» на покупку Домашнего кинотеатра номиналом 250000р.',
        self::TYPE_SPECIAL_PRIZE => 'Бокс для вечеринки «Delicados».',
        self::TYPE_MAIN_PRIZE => 'Главный приз 500000р.',
        self::TYPE_GAME_PRIZE => 'Годовой запас «Delicados».',
    ];

    public const TYPE_MAP_TELEGRAM_BOT = [
        self::TYPE_DIGITAL => 'Диджитал-подарок',
        self::TYPE_CERT_MAGNIT_1000 => 'Сертификат Магнит 1 000 рублей.',
        self::TYPE_CERT_MAGNIT_2000 => 'Сертификат Магнит, номиналом 2 000 рублей.',
        self::TYPE_CERT_MVIDEO_3500 => 'Сертификат М.Видео на покупку Портативной колонки номиналом 3 500 рублей!',
        self::TYPE_CERT_MVIDEO_15000 => 'Сертификат М.Видео на покупку Пати-колонки номиналом 15 000 рублей!',
        self::TYPE_CERT_MVIDEO_250000 => 'Сертификат М.Видео на покупку Домашнего кинотеатра номиналом 250 000 рублей!',
        self::TYPE_SPECIAL_PRIZE => 'Бокс для вечеринки «Delicados»!',
        self::TYPE_MAIN_PRIZE => ' ',
        self::TYPE_GAME_PRIZE => 'Годовой запас Delicados!',
    ];

    public const CERTIFICATE_PATH = '@app/html/prizes/';
    public const CERTIFICATE_URL_PATH = '/prizes/';

    public $fingerprint;
    public $region_type;
    public $ip;

    public $receipt_buy_at;
    public $receipt_address;
    public $receipt_number;
    public $receipt_sum;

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
        return 'prize';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['fingerprint', 'region_type', 'ip'], 'safe'],
        ];
    }

    public function beforeSave($insert): bool
    {
        if ($insert) {
            $this->status_at = MyHelper::now();
        }
        return parent::beforeSave($insert);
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

    public function getMail(): ActiveQuery|Mail
    {
        return $this->hasOne(Mail::class, [
            'id' => 'mail_id',
        ]);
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
            'type' => 'Тип',
            'category' => 'Категория',
            'code' => 'Код',
            'data' => 'Данные',
            'use' => 'Использован',
            'use_at' => 'Дата использования',
            'alert' => 'Оповещен',
            'alert_at' => 'Дата оповещения',
            'mail_id' => 'ID письма',
            'status' => 'Статус',
            'status_at' => 'Дата изменения статуса',
            'reject_reason' => 'Причина отлонения',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата изменения',
            'fingerprint' => 'Фингерпринт',
            'region_type' => 'Территория',
            'ip' => 'IP',
            'receipt_buy_at' => 'Дата покупки',
            'receipt_address' => 'Адрес магазина',
            'receipt_number' => 'Номер чека',
            'receipt_sum' => 'Сумма чека',
            'stage' => 'Дата розыгрыша',
            'file' => 'Электронный приз',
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
                        return $model->profile ? Html::a($model->profile->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile->id]), ['data-pjax' => 0]) : null;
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
            'fingerprint' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Receipt::class,
                    "table" => "receipt",
                    "searchFields" => [
                        'hash' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->receipt?->hash;
                    }
                ],
            ],
            'receipt_number' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return $model->receipt ? $model->receipt->fdn : null;
                },
                "table" => false,
                "creatable" => false,
                "updatable" => false
            ],
            'receipt_buy_at' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return ($model->receipt && $model->receipt->buy_at) ? date('d.m.Y H:i:s', strtotime($model->receipt->buy_at)) : null;
                },
                "table" => false,
                "creatable" => false,
                "updatable" => false
            ],
            'receipt_sum' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    return $model->receipt ? round(($model->receipt->sum) / 100, 2) . '₽' : null;
                },
                "table" => false,
                "creatable" => false,
                "updatable" => false
            ],
            'receipt_address' => [
                "type" => "string",
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    if ($model->receipt){
                        $file = Yii::getAlias('@app') . '/data/serialize/fns_data/' . $model->receipt->id . '.srz';
                        if (file_exists($file)) {
                            $v = @file_get_contents($file);
                            $fieldValue = unserialize($v);
                            if (is_array($fieldValue) && array_key_exists('retailPlaceAddress', $fieldValue) && @strlen($fieldValue['retailPlaceAddress']) > 0) {
                                return $fieldValue['retailPlaceAddress'];
                            } elseif ($fieldValue instanceof GetTicketResult) {
                                return $fieldValue->Ticket['content']['retailPlaceAddress'];
                            }
                        }
                        return '';
                    }
                    return null;
                },
                "table" => false,
                "creatable" => false,
                "updatable" => false
            ],
            'ip' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Receipt::class,
                    "table" => "receipt",
                    "searchFields" => [
                        'ip' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->receipt?->ip;
                    }
                ],
            ],
            'category' => [
                "type" => "array",
                "format" => "select",
                "items" => self::CATEGORY_MAP
            ],
            'type' => [
                "type" => "array",
                "format" => "select",
                "items" => self::TYPE_MAP
            ],
            'code' => [
                "type" => "string",
            ],
            "file" => [
                "type" => "array",
                "format" => "select",
                "editable" => true,
                "items" => self::getCertificatesFileNames(),
            ],
            'use' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'use_at' => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'alert' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'alert_at' => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
            'mail_id' => [
                "type" => "integer",
                "format" => "relation",
                "relationData" => [
                    "className" => Mail::class,
                    "table" => "mail",
                    "searchFields" => [
                        'id' => '='
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->mail ? Html::a($model->mail->id, Url::toRoute(['/mails/manage/view', 'id' => $model->mail->id]), ['data-pjax' => 0]) : null;
                    }
                ],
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
                "type" => "string",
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
            "stage" => [
                "type" => "string",
                "format" => "date",
                "updatable" => false
            ],
        ];
    }

    public function changeStatus($status, $reject_reason, $attributes = []): void
    {
        $this->updateAttributes(array_merge([
            'status' => $status,
            'status_at' => MyHelper::now(),
            'reject_reason' => $reject_reason,
        ], $attributes));
    }

    /**
     * @return array|string[]
     */
    private static function getCertificatesFileNames(): array
    {
        $files = glob('' . Yii::getAlias(self::CERTIFICATE_PATH) . '*.*');
        if (empty($files)) {
            return [];
        }
        return array_map(function ($fileName) {
            return basename($fileName);
        }, $files);
    }

    public function getCertificatePath()
    {
        return Yii::getAlias(self::CERTIFICATE_PATH) . $this->file;
    }

    public function getCertificateUrl()
    {
        return \Yii::$app->request->hostInfo . self::CERTIFICATE_URL_PATH . $this->file;
    }

    public function getDownloadUrl()
    {
        return !empty($this->file)
            ? \Yii::$app->request->hostInfo . "/prizes/api/download/" . $this->id
            : null;
    }
}
