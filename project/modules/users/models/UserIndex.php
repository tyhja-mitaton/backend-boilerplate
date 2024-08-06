<?php

namespace app\modules\users\models;

use app\components\traits\Search;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;
use yii\helpers\ArrayHelper;

/**
 * UserSearch represents the model behind the search form of `app\modules\users\models\User`.
 */
class UserIndex extends User
{
    use Search;

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [['email', 'phone', 'first_name', 'last_name', 'patronymic', 'password_hash', 'password_crypt', 'auth_key', 'status', 'role', 'created_at', 'updated_at'], 'safe'],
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
