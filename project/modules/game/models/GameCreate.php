<?php

namespace app\modules\game\models;

use app\components\helpers\Password;

class GameCreate extends Game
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
