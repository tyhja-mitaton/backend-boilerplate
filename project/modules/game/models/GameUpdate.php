<?php

namespace app\modules\game\models;

class GameUpdate extends Game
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
