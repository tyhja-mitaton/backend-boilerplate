<?php

namespace app\modules\congratulations\models;

use app\components\helpers\Password;

/**
 * CongratulationSearch represents the model behind the search form of `app\modules\congratulations\models\Congratulation`.
 */
class CongratulationCreate extends Congratulation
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
