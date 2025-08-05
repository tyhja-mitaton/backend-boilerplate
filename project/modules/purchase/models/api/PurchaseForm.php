<?php

namespace app\modules\purchase\models\api;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\purchase\models\Purchase;
use app\modules\profiles\models\Profile;
use Yii;

/**
 * This is the model form class for API.
 */
class PurchaseForm extends Purchase
{
    public function beforeValidate()
    {
        $user = Yii::$app->user->identity;
        if ($user instanceof Profile && !empty($user->telegram_id)) {
            $this->telegram_id = $user->telegram_id;
        }
        return parent::beforeValidate();
    }

    public function fields(): array
    {
        return [
            'telegram_id',
            'button',
            'created_at',
        ];
    }
}
