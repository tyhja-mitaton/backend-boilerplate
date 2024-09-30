<?php

namespace app\modules\receipts\models\api;

use app\modules\prizes\models\api\ProfilePrizes;
use app\modules\prizes\models\Prize;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptProduct;

/**
 */
class ProfileReceipt extends Receipt
{

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
        ];
    }

    public function fields(): array
    {
        $fields = [];
        $fields['id'] = function () {
            return $this->fakeId;
        };
        $fields['created_at'] = function () {
            return $this->created_at ? date('d.m.Y', strtotime($this->created_at)) : null;
        };
        $fields['status'] = 'status';
        $fields['status_name'] = function () {
            return Receipt::STATUS_MAP[$this->status];
        };
        $fields['qr'] = function () {
            $explodeItems = null;
            if ($this->qr) {
                parse_str($this->qr, $explodeItems);
            }
            return $explodeItems;
        };
        $fields['sum'] = function () {
            return round(($this->sum) / 100, 2);
        };
        $fields['photos'] = 'photosWithLink';
        $fields['reject_reason'] = 'reject_reason';
        $fields['info'] = function () {
            if ($this->status == Receipt::STATUS_APPROVED) {
                $exists = ReceiptProduct::find()->where(['receipt_id' => $this->id, 'promotional' => 'yes'])->exists();
                return $exists ? 'В чеке товары-партнёры' : 'В чеке нет товаров-партнёров';
            }
            return '';
        };
        $fields['prizes'] = function () {
            return ProfilePrizes::find()
                ->where([
                    'status' => Prize::STATUS_APPROVED,
                    'profile_id' => $this->profile_id,
                    'receipt_id' => $this->id
                ])->all();
        };
        return $fields;
    }
}
