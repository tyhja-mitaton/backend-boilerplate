<?php

namespace app\modules\congratulations\models;

use app\components\ActiveRecord;
use app\components\interfaces\YesOrNoInterface;
use app\components\traits\FirstOrCreate;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\httpclient\Client;

/**
 * This is the model class for table "congratulation".
 *
 * @property int $id
 * @property int $key
 * @property string $created_at
 * @property string $updated_at
 * @property string $text
 * @property string $ip
 * @property string $first_name [varchar(255)]
 * @property int $first_name_id [int(11)]
 * @property string $last_name [varchar(255)]
 * @property string $last_name_id [varchar(255)]
 * @property int $text_id [int(11)]
 * @property-read ActiveQuery|CongratulationText $_firstName
 * @property-read ActiveQuery|CongratulationText $_lastName
 * @property-read ActiveQuery|CongratulationText $_text
 * @property int $code [int(11)]
 */
class Congratulation extends ActiveRecord implements YesOrNoInterface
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
        return 'congratulation';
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

    public function get_firstName(): ActiveQuery|CongratulationText
    {
        return $this->hasOne(CongratulationText::class, [
            'id' => 'first_name_id',
        ]);
    }

    public function get_lastName(): ActiveQuery|CongratulationText
    {
        return $this->hasOne(CongratulationText::class, [
            'id' => 'last_name_id',
        ]);
    }

    public function get_text(): ActiveQuery|CongratulationText
    {
        return $this->hasOne(CongratulationText::class, [
            'id' => 'text_id',
        ]);
    }


    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'first_name' => 'Имя',
            'last_name' => 'Отчество',
            'text' => 'Текст',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата изменения',
            'ip' => 'IP',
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
            'first_name' => [
                "type" => "string",
            ],
            'last_name' => [
                "type" => "string",
            ],
            'text' => [
                "type" => "string",
            ],
            'ip' => [
                "type" => "string",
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

    public function fields(): array
    {
        $fields = parent::fields();
        unset($fields['created_at'], $fields['updated_at'], $fields['ip']);
        $fields['first_name_key'] = function () {
            return $this->_firstName?->key;
        };
        $fields['last_name_key'] = function () {
            return $this->_lastName?->key;
        };
        $fields['text_key'] = function () {
            return $this->_text?->key;
        };
        $fields['link'] = function () {
            $data = [
                'text' => $this->_text?->key
            ];
            if ($this->_firstName) {
                $data['firstname'] = $this->_firstName?->key;
            }
            if ($this->_lastName) {
                $data['patronymic'] = $this->_lastName?->key;
            }
            $client = new Client([
                'baseUrl' => 'https://generator.mnbvcx.ru'
            ]);
            $request = $client->createRequest()
                ->setMethod('GET')
                ->setUrl('preview')
                ->setData($data)->send();
            return $request->isOk ? $request->getContent() : '';
        };
        return $fields;
    }
}
