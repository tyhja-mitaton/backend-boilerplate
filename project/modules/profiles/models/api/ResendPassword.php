<?php

namespace app\modules\profiles\models\api;

use yii\base\Model;

/**
 * ResendPassword is the model behind the login form.
 *
 */
class ResendPassword extends Model
{
    public $email;
    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            [['email'], 'required'],
            ['email', 'email'],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'email' => 'Email',
        ];
    }

}
