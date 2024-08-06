<?php

namespace app\modules\logs\models;

use app\components\helpers\Password;

/**
 * LogSearch represents the model behind the search form of `app\modules\logs\models\Log`.
 */
class LogCreate extends Log
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe', 'on' => ['default', 'index']],
        ];
    }

}
