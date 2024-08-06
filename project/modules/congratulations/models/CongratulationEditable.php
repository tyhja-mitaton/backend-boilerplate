<?php

namespace app\modules\congratulations\models;

use app\components\helpers\Password;

/**
 * CongratulationEditable represents the model behind the search form of `app\modules\congratulations\models\Congratulation`.
 */
class CongratulationEditable extends Congratulation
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


    /**
     * @param $insert
     * @return bool
     */
    public function beforeSave($insert): bool
    {
        return parent::beforeSave($insert);
    }

}
