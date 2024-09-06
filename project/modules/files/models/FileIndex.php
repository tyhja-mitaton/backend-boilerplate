<?php

namespace app\modules\files\models;

use app\components\ActiveRecord;
use app\components\traits\FirstOrCreate;
use app\components\traits\Search;
use app\modules\receipts\models\FileHistory;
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
 * This is the model class for table "file".
 *
 * @property int $id
 * @property string $created_at
 * @property string $updated_at
 * @property string $file [varchar(50)]
 * @property string $value [varchar(255)]
 * @property string $group [varchar(255)]
 * @property string $name [varchar(255)]
 * @property string $description [varchar(255)]
 */
class FileIndex extends File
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
     * @file array $files
     * @file null[] $limits
     * @file bool $count
     * @file null $relations
     * @return string|int|bool|DataReader|ActiveDataProvider|Command|null
     * @throws \yii\db\Exception
     */
    public function search(array $files, array $limits = [], bool $count = false, $relations = null): string|int|bool|DataReader|null|ActiveDataProvider|Command
    {
        return self::genSearch($this, $files, $limits, $count, $relations);
    }

}
