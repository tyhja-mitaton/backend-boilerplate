<?php

namespace app\modules\profiles\models;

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
 * @property int $client_id [bigint(20)]
 * @property int $request_id [int(11)]
 * @property string $ya_date [date]
 * @property int $ya_is_new_user [int(1)]
 * @property int $ya_visit_duration [int(11)]
 * @property int $ya_bounce [int(1)]
 * @property string $ya_goals_id
 * @property string $ya_first_traffic_source [varchar(255)]
 * @property int $ya_device_category [int(3)]
 * @property int $ya_window_client_width [int(11)]
 * @property int $ya_window_client_height [int(11)]
 */
class ProfileYaVisit extends ActiveRecord implements YesOrNoInterface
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
        return 'profile_ya_visits';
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

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'profile_id' => 'Участник',
            'ya_goals_id' => 'Цели',
            'ya_date' => 'Дата визита',
            'created_at' => 'Дата парса',
            'client_id' => 'ID пользователя',
            'request_id' => 'ID запроса',
            'ya_is_new_user' => 'Новый пользователь',
            'ya_visit_duration' => 'Время визита',
            'ya_bounce' => 'Отказность',
            'ya_first_traffic_source' => 'Источник трафика',
            'ya_device_category' => 'Тип устройства',
            'ya_window_client_width' => 'Ширина окна',
            'ya_window_client_height' => 'Висота окна',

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
            'ya_goals_id' => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            'ya_date' => [
                "type" => "string",
                "format" => "date",
                "creatable" => false,
                "updatable" => false
            ],
            'client_id' => [
                'type' => 'integer'
            ],
            'request_id' =>  [
                'type' => 'integer'
            ],
            'ya_is_new_user' =>  [
                'type' => 'integer'
            ],
            'ya_visit_duration' =>  [
                'type' => 'integer'
            ],
            'ya_bounce' =>  [
                'type' => 'integer'
            ],
            'ya_first_traffic_source' =>  [
                'type' => 'string'
            ],
            'ya_device_category' =>  [
                'type' => 'string'
            ],
            'ya_window_client_width' =>  [
                'type' => 'integer'
            ],
            'ya_window_client_height' =>  [
                'type' => 'integer'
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
