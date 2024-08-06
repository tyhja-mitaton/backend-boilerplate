<?php

namespace app\modules\logs\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use app\modules\profiles\models\Profile;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "log".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property int $profile_id [int(11)]
 * @property string $ip [varchar(255)]
 * @property-read Profile $profile
 * @property string $module [varchar(255)]
 * @property string $controller [varchar(255)]
 * @property string $action [varchar(255)]
 * @property string $route [varchar(255)]
 * @property string $headers
 * @property string $request
 * @property string $response
 * @property int $code [int(11)]
 */
class Log extends ActiveRecord implements YesOrNoInterface
{
    use FirstOrCreate;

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
        return 'log';
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe', 'on' => ['default', 'index']],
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
            'ip' => 'IP',
            'route' => 'Путь',
            'request' => 'Запрос',
            'response' => 'Ответ',
            'code' => 'Код',
            'created_at' => 'Дата добавления',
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
                        return $model->profile ? Html::a($model->profile->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile->id]), ['data-pjax' => 0]) : '';
                    }
                ],
            ],
            'route' => [
                "type" => "string",
            ],
            'ip' => [
                "type" => "string",
            ],
            'request' => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            'response' => [
                "type" => "string",
                "format" => "json-renderer"
            ],
            'code' => [
                "type" => "integer",
            ],
            "created_at" => [
                "type" => "string",
                "format" => "date-time",
                "creatable" => false,
                "updatable" => false
            ],
        ];
    }

}
