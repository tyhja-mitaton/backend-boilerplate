<?php

namespace app\modules\receipts\models;

use app\components\helpers\Password;
use GuzzleHttp\Exception\GuzzleException;

/**
 * ReceiptUpdate represents the model behind the search form of `app\modules\receipts\models\Receipt`.
 */
class ReceiptUpdate extends Receipt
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
     * @throws GuzzleException
     */
    public function beforeSave($insert): bool
    {
        $this->saveHistory(ReceiptHistory::ACTION_UPDATE);
        return parent::beforeSave($insert);
    }

}
