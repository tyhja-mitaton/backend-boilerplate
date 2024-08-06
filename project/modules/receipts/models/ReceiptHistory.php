<?php

namespace app\modules\receipts\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use app\modules\profiles\models\Profile;
use app\modules\users\models\User;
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
 * @property-read Profile $profile
 * @property-read User $user
 * @property int $receipt_id [int(11)]
 * @property string $name [varchar(255)]
 * @property-read Receipt|ActiveQuery $receipt
 * @property string $data
 * @property int $user_id [int(11)]
 * @property string $action [varchar(10)]
 */
class ReceiptHistory extends ActiveRecord implements YesOrNoInterface
{
    use Search;
    use FirstOrCreate;

    public const ACTION_UPDATE = 'update';
    public const ACTION_CREATE = 'create';
    public const ACTION_EDIT = 'edit';
    public const ACTION_STATUS = 'status';

    public const ACTION_MAP = [
        self::ACTION_UPDATE => 'Страница обновления',
        self::ACTION_CREATE => 'Страница добавления',
        self::ACTION_EDIT => 'Редактирование',
        self::ACTION_STATUS => 'Изменения статуса',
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
        return 'receipt_history';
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

    public function getUser(): ActiveQuery|User
    {
        return $this->hasOne(User::class, [
            'id' => 'user_id',
        ]);
    }

    public function getReceipt(): ActiveQuery|Receipt
    {
        return $this->hasOne(Receipt::class, [
            'id' => 'receipt_id',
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
            'user_id' => 'Пользователь',
            'receipt_id' => 'Чек',
            'data' => 'Данные',
            'action' => 'Действия',
            'created_at' => 'Дата',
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
            'user_id' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => User::class,
                    "table" => "user",
                    "searchFields" => [
                        'id' => '=', 'first_name' => 'like', 'last_name' => 'like', 'email' => 'like'
                    ],
                    "show" => function ($model, $export = false) {
                        /* @var $model self */
                        return $model->user ? Html::a($model->user->email, Url::toRoute(['/users/manage/view', 'id' => $model->user->id]), ['data-pjax' => 0]) : null;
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
            'data' => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            'action' => [
                "type" => "array",
                "format" => "select",
                "items" => self::ACTION_MAP,
            ],
            "created_at" => [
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
