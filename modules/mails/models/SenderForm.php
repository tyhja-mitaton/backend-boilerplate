<?php

namespace app\modules\mails\models;

use Exception;
use sizeg\jwt\Jwt;
use Yii;
use app\modules\users\models\User;
use yii\base\Model;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read User|null $user
 *
 */
class SenderForm extends Model
{
    public $email;
    public $project_key;
    public $template;
    public $param1;
    public $param2;
    public $param3;
    public $param4;
    public $param5;
    public $param6;
    public $param7;
    public $param8;
    public $param9;
    public $param10;
    public $value1;
    public $value2;
    public $value3;
    public $value4;
    public $value5;
    public $value6;
    public $value7;
    public $value8;
    public $value9;
    public $value10;
    public $file;

    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            [['project_key', 'template', 'email'], 'required'],
            [['email'], 'email'],
            [['param1', 'param2', 'param3', 'param4', 'param5', 'param6', 'param7', 'param8', 'param9', 'param10'], 'safe'],
            [['value1', 'value2', 'value3', 'value4', 'value5', 'value6', 'value7', 'value8', 'value9', 'value10'], 'safe'],
            ['file', 'file', 'skipOnEmpty' => true],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'email' => 'Email',
            'project_key' => 'Ключ проекта',
            'template' => 'Шаблон',
            'file' => 'Файл',
            'param1' => 'Параметр 1',
            'value1' => 'Значение параметра 1',
            'param2' => 'Параметр 2',
            'value2' => 'Значение параметра 2',
            'param3' => 'Параметр 3',
            'value3' => 'Значение параметра 3',
            'param4' => 'Параметр 4',
            'value4' => 'Значение параметра 4',
            'param5' => 'Параметр 5',
            'value5' => 'Значение параметра 5',
            'param6' => 'Параметр 6',
            'value6' => 'Значение параметра 6',
            'param7' => 'Параметр 7',
            'value7' => 'Значение параметра 7',
            'param8' => 'Параметр 8',
            'value8' => 'Значение параметра 8',
            'param9' => 'Параметр 9',
            'value9' => 'Значение параметра 9',
            'param10' => 'Параметр 10',
            'value10' => 'Значение параметра 10',
        ];
    }

}
