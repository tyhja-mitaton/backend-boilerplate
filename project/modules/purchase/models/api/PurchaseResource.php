<?php

namespace app\modules\purchase\models\api;

use app\modules\purchase\models\Purchase;

/**
 * This is the view model class for table "quest".
 */
class PurchaseResource extends Purchase
{
    public function fields(): array
    {
        return [
            'telegram_id',
            'button',
            'created_at',
        ];
    }
}
