<?php

namespace app\modules\game\models;

class GameEditable extends Game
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

    public function edit($field, $value, $validate = true): bool
    {
        return false;
    }
}
