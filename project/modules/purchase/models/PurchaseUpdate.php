<?php

namespace app\modules\purchase\models;

class PurchaseUpdate extends Purchase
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
