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
        if ($field == 'is_valid' && empty($value)) {
            $this->is_valid = null;
        }

        return parent::edit($field, $value, $validate);
    }
}
