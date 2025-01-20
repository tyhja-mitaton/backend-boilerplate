<?php

namespace app\modules\mails\jobs;

use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfile;
use yii\base\BaseObject;
use yii\console\Exception;

class TelegramSenderJob extends BaseObject implements \yii\queue\JobInterface
{

    /* @var int */
    public $modelId;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $model = TelegramSending::findOne($this->modelId);
        if (!$model) {
            throw new Exception('Model not found');
        }
        $model->updateAttributes(['status' => TelegramSending::STATUS_SENDING]);
        $result = true;
        foreach ($model->telegramSendingProfiles as $telegramSendingProfile) {
            if($telegramSendingProfile->send($telegramSendingProfile)) {
                $telegramSendingProfile->updateAttributes(['status' => TelegramSendingProfile::STATUS_SUCCESS]);
            } else {
                $result = false;
                $telegramSendingProfile->updateAttributes(['status' => TelegramSendingProfile::STATUS_ERROR]);
            }
        }
        if($result) {
            $model->updateAttributes(['status' => TelegramSending::STATUS_END_SUCCESS]);
        } else {
            $model->updateAttributes(['status' => TelegramSending::STATUS_END_WITH_ERRORS]);
        }
    }

}
