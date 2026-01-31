<?php

namespace app\modules\raffles\models;

use app\components\ActiveRecord;
use app\components\helpers\MyHelper;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\modules\games\models\Game;
use app\modules\mails\models\Mail;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "raffle".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $category [varchar(20)]
 * @property string $data
 * @property string $region_type
 * @property int $prize1 [int(11)]
 * @property int $prize2 [int(11)]
 * @property int $prize3 [int(11)]
 * @property int $prize4 [int(11)]
 * @property int $prize5 [int(11)]
 * @property int $prize6 [int(11)]
 * @property int $prize7 [int(11)]
 * @property int $prize8 [int(11)]
 * @property int $prize9 [int(11)]
 * @property int $prize10 [int(11)]
 * @property int $prize11 [int(11)]
 * @property string $start [datetime]
 * @property string $end [datetime]
 * @property string $raffle_date [datetime]
 * @property string $raffle [varchar(3)]
 * @property string $raffle_at [datetime]
 * @property string $formula [varchar(20)]
 */
class Raffle extends ActiveRecord implements YesOrNoInterface
{
    use FirstOrCreate;

    public const CATEGORY_GARANT = 'garant';
    public const CATEGORY_WEEK = 'week';
    public const CATEGORY_PARTNER = 'partner';
    public const CATEGORY_SPEC = 'spec';
    public const CATEGORY_MAIN = 'main';

    public const CATEGORY_MAP = [
        self::CATEGORY_MAIN => 'Главный',
        self::CATEGORY_WEEK => 'Еженедельный',
        self::CATEGORY_SPEC => 'Специальный',
        self::CATEGORY_PARTNER => 'За покупку товаров-партнеров',
        self::CATEGORY_GARANT => 'Гарантированный',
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
        return 'raffle';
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
            'profile_id' => 'Участник',
            'receipt_id' => 'Чек',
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
                "type" => "string",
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
            'category' => [
                "type" => "array",
                "format" => "select",
                "items" => self::CATEGORY_MAP
            ],
            'code' => [
                "type" => "string",
            ],
            'use' => [
                "type" => "array",
                "format" => "select",
                "items" => YesOrNoInterface::YESORNO_MAP
            ],
            'use_at' => [
                "type" => "string",
                "format" => "date",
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
                "format" => "date",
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
                "items" => Prize::STATUS_MAP
            ],
            'status_at' => [
                "type" => "string",
                "format" => "date",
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
}
