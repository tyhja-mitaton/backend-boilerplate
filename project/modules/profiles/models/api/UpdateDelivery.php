<?php

namespace app\modules\profiles\models\api;

use app\modules\profiles\models\ProfileUpdate;
use GuzzleHttp\Exception\GuzzleException;

/**
 */
class UpdateDelivery extends Profile
{

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['delivery_fullname', 'delivery_phone'], 'required'],
            [['delivery_agree'], 'compare', 'skipOnEmpty' => false, 'compareValue' => 'yes', 'message' => 'Необходимо дать согласие.'],
        ];
    }

}
