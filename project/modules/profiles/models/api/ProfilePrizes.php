<?php

namespace app\modules\profiles\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\prizes\models\PrizeIndex;

/**
 */
class ProfilePrizes extends PrizeIndex
{

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }

    public function fields(): array
    {
        return [
            'id' => 'id',
            'type' => 'type',
            'push' => 'push',
        ];
    }
}
