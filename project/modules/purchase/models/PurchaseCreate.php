<?php

namespace app\modules\purchase\models;


class PurchaseCreate extends Purchase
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
