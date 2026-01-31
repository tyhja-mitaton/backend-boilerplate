<?php

namespace app\modules\receipts\models;

use app\components\traits\Search;
use app\modules\prizes\models\CurrentActionPrizeStrategy;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\db\Exception;

/**
 * ReceiptSearch represents the model behind the search form of `app\modules\receipts\models\Receipt`.
 */
class ReceiptMainRafflesIndex extends Receipt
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

    public static function find()
    {
        return CurrentActionPrizeStrategy::getReceiptForMainRaffleQuery();
    }
}
