<?php

namespace app\commands;

use app\components\Report;
use app\modules\mails\jobs\TelegramSenderJob;
use app\modules\mails\models\TelegramSending\TelegramSending;
use yii\console\Controller;

class SendingController extends Controller
{
    public function actionTelegramSending()
    {
        $sendings = TelegramSending::find()
            ->where(['status' => [TelegramSending::STATUS_NEW, TelegramSending::STATUS_WAITING]])
            ->andWhere(['>', 'auto_sending_period', 0])
            ->all();
        /** @var TelegramSending $sending */
        foreach ($sendings as $sending) {
            $nextSendingTime = !empty($sending->sending_at)
                ? strtotime($sending->sending_at) + ($sending->auto_sending_period * 24 * 60 * 60)
                : null;
            $currentTime = time() - (30 * 60);
            if (!empty($nextSendingTime) && $nextSendingTime > $currentTime) {
                continue;
            }
            \Yii::$app->queue->push(new TelegramSenderJob(['modelId' => $sending->id]));
        }
    }
}
