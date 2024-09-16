<?php

namespace app\modules\logs\models;

use app\components\helpers\Password;

/**
 * LogEditable represents the model behind the search form of `app\modules\logs\models\Log`.
 */
class LogEditable extends Log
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
