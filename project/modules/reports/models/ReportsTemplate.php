<?php

namespace app\modules\reports\models;

use Yii;
use yii\helpers\Json;

/**
 * This is the model class for table "reports_template".
 *
 * @property int $id
 * @property string $name
 * @property array|string $content
 * @property int $created_at Дата создания
 * @property int $updated_at Дата обновления
 */
class ReportsTemplate extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'reports_template';
    }

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        $this->on(self::EVENT_AFTER_FIND, [$this, 'decodeContent']);
        $this->on(self::EVENT_BEFORE_INSERT, [$this, 'encodeContent']);
        $this->on(self::EVENT_BEFORE_UPDATE, [$this, 'encodeContent']);
    }

    /**
     * @inheritdoc
     */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => 'yii\behaviors\TimestampBehavior',
            ]
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['content'], 'safe'],
            [['created_at', 'updated_at'], 'integer'],
            [['name'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'content' => 'Content',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
        ];
    }

    /**
     * @param array $toArray
     * @return void
     */
    public function setParamsReport(array $toArray): void
    {
        $this->content = $toArray;
    }

    /**
     * @return void
     */
    protected function encodeContent(): void
    {
        if (!empty($this->content) && is_array($this->content)) {
            $this->content = Json::encode($this->content);
        }else {
            $this->content = '';
        }
    }

    /**
     * @return void
     */
    protected function decodeContent(): void
    {
        if (!empty($this->content) && is_string($this->content)) {
            $this->content = Json::decode($this->content);
        } else {
            $this->content = [];
        }
    }
}
