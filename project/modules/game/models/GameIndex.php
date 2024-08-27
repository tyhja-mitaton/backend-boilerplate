<?php

namespace app\modules\game\models;

use app\components\traits\Search;
use app\modules\profiles\models\Profile;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * GameSearch represents the model behind the search form of `app\modules\game\models\Game`.
 */
class GameIndex extends Game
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
            'question_number' => [
                "type" => "integer",
                "creatable" => false,
                "updatable" => false,
            ],
            "correct_answer_one" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "correct_answer_two" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "answer_one" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "answer_two" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "fingerprint" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "ip_address" => [
                "type" => "string",
                "creatable" => false,
                "updatable" => false
            ],
            "is_correct_answer" => [
                "type" => "array",
                "format" => "select",
                "items" => [0 => "Нет", 1 => "Да"],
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
