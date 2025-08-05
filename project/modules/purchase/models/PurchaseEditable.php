<?php

namespace app\modules\purchase\models;

class PurchaseEditable extends Purchase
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
