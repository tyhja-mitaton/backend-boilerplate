<?php

namespace app\modules\params\models;

use app\components\ActiveRecord;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use app\modules\receipts\models\ParamHistory;
use app\modules\users\models\User;
use Exception;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\Command;
use yii\db\DataReader;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

/**
 * This is the model class for table "param".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $param [varchar(50)]
 * @property string $value [varchar(255)]
 * @property string $group [varchar(255)]
 * @property string $name [varchar(255)]
 * @property string $description [varchar(255)]
 */
class ParamIndex extends Param
{
    use Search;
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
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param null[] $limits
     * @param bool $count
     * @param null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws \yii\db\Exception
     */
    public function search(array $params, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        return self::genSearch($this, $params, $limits, $count, $relations);
    }

}
