<?php

namespace app\modules\profiles\models\api;

use yii\base\Model;

/**
 * ResendPassword is the model behind the login form.
 *
 */
class ChangePassword extends Model
{
    public $old_password;
    public $new_password;
    public $confirm_new_password;
    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            [['old_password', 'new_password', 'confirm_new_password'], 'required'],
            [['confirm_new_password'], 'compare', 'compareAttribute' => 'new_password'],
            [['old_password'], 'validateOldPassword'],
        ];
    }

    public function validateOldPassword($attribute, $params)
    {
        if (\Yii::$app->user->identity->_password !== $this->{$attribute}){
            $this->addError($attribute, 'Введен не верный пароль');
        }
    }
    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'old_password' => 'Старый пароль',
            'new_password' => 'Новый пароль',
            'confirm_new_password' => 'Повтор нового пароля'
        ];
    }

}
