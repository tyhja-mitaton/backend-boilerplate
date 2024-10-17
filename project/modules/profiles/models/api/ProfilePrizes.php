<?php

namespace app\modules\profiles\models\api;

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
            'prize_link' => function () {
                return $this->file ? $this->getCertificateUrl() : '';
            },
        ];
    }
}
