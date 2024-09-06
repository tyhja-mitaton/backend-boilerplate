<?php

namespace app\modules\receipts\models;

use app\components\helpers\Password;

/**
 * ReceiptSearch represents the model behind the search form of `app\modules\receipts\models\Receipt`.
 */
class ReceiptCreate extends Receipt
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

    public function beforeSave($insert): bool
    {
        $this->saveHistory(ReceiptHistory::ACTION_CREATE);
        return parent::beforeSave($insert);
    }
}
