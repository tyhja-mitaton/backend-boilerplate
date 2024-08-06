<?php

namespace app\modules\prizes\models;

use app\components\helpers\Password;

/**
 * PrizeEditable represents the model behind the search form of `app\modules\prizes\models\Prize`.
 */
class PrizeEditable extends Prize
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
