<?php

namespace app\modules\profiles\models\api;

use app\modules\profiles\models\ProfileUpdate;
use GuzzleHttp\Exception\GuzzleException;

/**
 */
class FinishProfile extends Profile
{

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['email'], 'required'],
            //[['phone'], 'match', 'pattern' => '/7+\d{10}$/'],
            [['email'], 'unique'],
            // [['phone'], 'unique'],
            [['email'], 'email'],
            [['agree_pd'], 'in', 'range' => array_keys(self::YESORNO_MAP)],
            [['agree_pd'], 'default', 'value' => self::YESORNO_NO],
            [['agree_rules'], 'compare', 'skipOnEmpty' => true, 'compareValue' => 'yes', 'message' => 'Необходимо дать согласие.'],
            [['agree_other'], 'compare', 'skipOnEmpty' => false, 'compareValue' => 'yes', 'message' => 'Необходимо дать согласие.'],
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
