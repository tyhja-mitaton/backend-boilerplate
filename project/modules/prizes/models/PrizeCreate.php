<?php

namespace app\modules\prizes\models;

use app\components\helpers\Password;

/**
 * PrizeSearch represents the model behind the search form of `app\modules\prizes\models\Prize`.
 */
class PrizeCreate extends Prize
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }

}
