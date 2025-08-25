<?php

namespace app\modules\purchase\models;

use app\components\interfaces\YesOrNoInterface;
use app\components\traits\Search;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\profiles\models\Profile;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * GameSearch represents the model behind the search form of `app\modules\game\models\Quest`.
 */
class PurchaseIndex extends Purchase
{
    use Search;

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [$this->attributes(), 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios(): array
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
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
            'profile_id' => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'telegram_id' => 'like'
                    ],
                    "show" => function ($model, $export = true) {
                        /* @var $model self */
                        return $model->profile?->telegram_id
                            ? Html::a($model->profile?->telegram_id . '@tg.bot', Url::toRoute(['/profiles/manage/view', 'id' => $model->profile?->id]), ['data-pjax' => 0])
                            : Html::a($model->profile?->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile?->id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            "profile_email" => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'email' => 'like'
                    ],
                    "show" => function ($model, $export = true) {
                        /* @var $model self */
                        return Html::a($model->profile?->email, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile?->id]), ['data-pjax' => 0]);
                    }
                ]
            ],
            "profile_number" => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'phone' => 'like'
                    ],
                    "show" => function ($model, $export = true) {
                        /* @var $model self */
                        return Html::a($model->profile?->phone, Url::toRoute(['/profiles/manage/view', 'id' => $model->profile?->id]), ['data-pjax' => 0]);
                    }
                ],
            ],
            "number" => [
                "type" => "integer",
                "format" => "int64",
                "creatable" => false,
                "updatable" => false
            ],
            "city" => [
                "type" => "string",
                "format" => "relation",
                "relationData" => [
                    "className" => Profile::class,
                    "table" => "profile",
                    "searchFields" => [
                        'id' => '=', 'city' => 'like'
                    ],
                    "show" => function ($model, $export = true) {
                        /* @var $model self */
                        return $model->profile?->city;
                    }
                ],
            ],
            "result" => [
                "type" => "array",
                "format" => "select",
                "items" => ['На проверке', 'Подтверждён', 'Отклонён'],
                "customValue" => true,
                "show" => function ($model, $export = false) {
                    /* @var $model self */
                    if ($model->is_valid === null) {
                        return 'На проверке';
                    }
                    return $model->is_valid == 'yes' ? 'Подтверждён' : 'Отклонён';
                }
            ],
        ];
    }

    public function getResult()
    {
        if ($this->is_valid === null) {
            return 'На проверке';
        }
        return $this->is_valid == 'yes' ? 'Подтверждён' : 'Отклонён';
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
