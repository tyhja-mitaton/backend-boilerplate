<?php

namespace app\modules\mails\jobs;

use app\modules\mails\models\enums\SenderEventsEnum;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfile;
use yii\base\BaseObject;
use yii\console\Exception;

class TelegramSenderJob extends BaseObject implements \yii\queue\JobInterface
{
    /* @var int */
    public $modelId;

    /** @var TelegramSending  */
    private $model;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $this->model = TelegramSending::findOne($this->modelId);
        if (!$this->model) {
            throw new Exception('Model not found');
        }
        $this->model->updateAttributes(['status' => TelegramSending::STATUS_SENDING]);

        $result = true;
        $this->updateSendingProfiles();
        $sendingProfiles = $this->model->getTelegramSendingProfiles()->where(['status' => TelegramSendingProfile::STATUS_NEW])->all();

        /** @var TelegramSendingProfile $sendingProfile */
        foreach ($sendingProfiles as $sendingProfile) {
            if($sendingProfile->send($sendingProfile)) {
                $sendingProfile->updateAttributes(['status' => TelegramSendingProfile::STATUS_SUCCESS]);
            } else {
                $result = false;
                $sendingProfile->updateAttributes(['status' => TelegramSendingProfile::STATUS_ERROR]);
            }
        }

        if($result) {
            if (!empty($this->model->auto_sending_period)) {
                $this->model->updateAttributes(['status' => TelegramSending::STATUS_WAITING]);
            } else {
                $this->model->updateAttributes(['status' => TelegramSending::STATUS_END_SUCCESS]);
            }
        } else {
            $this->model->updateAttributes(['status' => TelegramSending::STATUS_END_WITH_ERRORS]);
        }

        $this->model->updateAttributes(['sending_at' => date('Y-m-d H:i:s')]);
    }

    private function updateSendingProfiles()
    {
        $this->model->profile_ids = SenderEventsEnum::from($this->model->event)->profileIds($this->model->profile_ids);
        if (!empty($this->model->auto_sending_period)) {
            $lastSendingIds = TelegramSendingProfile::find()
                ->select(['profile_id'])
                ->where(['status' => TelegramSendingProfile::STATUS_SUCCESS])
                ->column();
            if (!empty($lastSendingIds)) {
                $this->model->profile_ids = array_diff($this->model->profile_ids, $lastSendingIds);
            }
        }
        $this->model->saveTelegramSendingProfiles();
    }

}
