<?php

namespace app\modules\profiles\models\api;

use app\modules\profiles\models\ProfileUpdate;
use GuzzleHttp\Exception\GuzzleException;

/**
 */
class UpdateProfile extends Profile
{
    public $form_type;
    public $phone_code;
    public $password_new;
    public $password_new_confirm;

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            //[['first_name', 'email', 'phone'], 'required'],
            [['email'], 'unique'],
            [['phone'], 'unique'],
            [['form_type', 'phone_code'], 'safe'],
            [['email'], 'email'],
            [['password_new_confirm', 'password_new'], 'safe'],
            [['agree_pd', 'agree_rules'], 'compare', 'skipOnEmpty' => false, 'compareValue' => 'yes', 'message' => 'Необходимо дать согласие.'],
        ];
    }

}
