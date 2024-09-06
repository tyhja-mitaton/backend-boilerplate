<?php

namespace app\modules\profiles\models\api;

use app\modules\profiles\models\ProfileCreate;
use GuzzleHttp\Exception\GuzzleException;

/**
 */
class RegisterPhone extends ProfileCreate
{
    public $form_type;
    public $phone_code;

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['first_name', 'email', 'phone'], 'required'],
            [['phone'], 'match', 'pattern' => '/7+\d{10}$/'],
            [['email'], 'unique'],
            [['phone'], 'unique'],
            [['form_type', 'phone_code'], 'safe'],
            [['email'], 'email'],
            [['agree_pd'], 'compare', 'skipOnEmpty' => false, 'compareValue' => 'yes', 'message' => 'Необходимо дать согласие.'],
        ];
    }

    /**
     * @throws GuzzleException
     */
    public function afterSave($insert, $changedAttributes): void
    {
        parent::afterSave($insert, $changedAttributes);
        $this->sendRegisterEmailConfirm();
    }

}
