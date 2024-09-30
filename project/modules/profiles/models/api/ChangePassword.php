<?php

namespace app\modules\profiles\models\api;

use yii\base\Model;

/**
 * ResendPassword is the model behind the login form.
 *
 */
class ChangePassword extends Model
{
    public $new_password;
    public $confirm_new_password;

    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            [['new_password', 'confirm_new_password'], 'required'],
            [['confirm_new_password'], 'compare', 'compareAttribute' => 'new_password'],
        ];
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'new_password' => 'Новый пароль',
            'confirm_new_password' => 'Повтор нового пароля'
        ];
    }

}
