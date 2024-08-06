<?php

namespace app\modules\receipts\models;

use app\components\helpers\Password;
use GuzzleHttp\Exception\GuzzleException;
use yii\db\Exception;
use yii\helpers\Json;

/**
 * ReceiptEditable represents the model behind the search form of `app\modules\receipts\models\Receipt`.
 */
class ReceiptEditable extends Receipt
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
     * @throws Exception
     * @throws GuzzleException
     */
    public function edit($field, $value, $validate = true): bool
    {
        if ($field === 'qr' && $this->status === self::STATUS_APPROVED) {
            return false;
        }
        if ($field === 'status'){
            $this->changeStatus($value, $this->reject_reason);
            return true;
        }
        $save = parent::edit($field, $value, $validate);
        if ($field === 'reject_reason' && $this->status === self::STATUS_REJECTED){
            $this->sendReceiptStatusEmail(self::STATUS_REJECTED);
        }
        if ($save && $field === 'qr') {
            $this->updateAttributes(['fns' => 'no', 'fns_data' => null]);
            ReceiptProduct::deleteAll(['receipt_id' => $this->id]);
        }
        return $save;
    }

    /**
     * @param $insert
     * @return bool
     */
    public function beforeSave($insert): bool
    {
        $this->saveHistory(ReceiptHistory::ACTION_EDIT);
        return parent::beforeSave($insert);
    }

}
