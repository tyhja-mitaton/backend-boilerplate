<?php

namespace app\modules\profiles\jobs;

use app\components\UniSender;
use app\modules\profiles\models\Profile;
use yii\base\BaseObject;

class ResendPasswordEmailJob extends BaseObject implements \yii\queue\JobInterface, \yii\queue\RetryableJobInterface
{

    public $profileId;

    /**
     * @return void
     * @throws \yii\base\InvalidConfigException
     */
    public function execute($queue): void
    {
        $profile = $this->getProfile();
        if ($profile && $profile->email) {
            UniSender::sendMail($profile->email, 'resendPasswordEmail', [
                'Email' => $profile->email,
                'Password' => $profile->_tempPassword
            ], [], (int)$profile->id);
        }
    }

    private function getProfile(): ?Profile
    {
        if ($this->profileId !== null) {
            return Profile::findOne($this->profileId);
        }

        return null;
    }

    /**
     * Сколько раз повторять в случае ошибки
     */
    public function getTtr()
    {
        return 60; // Время (сек) до следующей попытки
    }

    /**
     * Сколько раз пытаться
     */
    public function canRetry($attempt, $error)
    {
        return $attempt < 10; // до 5 попыток
    }

}
