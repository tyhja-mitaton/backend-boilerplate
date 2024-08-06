<?php

namespace app\modules\receipts\models\api;

use app\modules\receipts\models\Receipt;

/**
 */
class WidgetReceipt extends Receipt
{
    public $userUuid;
    public $qrAsString;
    public $meta;

    public function rules(): array
    {
        return [
            [$this->attributes(), 'safe'],
            [['userUuid', 'qrAsString', 'meta'], 'safe'],
        ];
    }

    public function fields(): array
    {
        $fields = [];//parent::fields();
        $fields['id'] = function () {
            return $this->fakeId;
        };
        return $fields;
    }
}
