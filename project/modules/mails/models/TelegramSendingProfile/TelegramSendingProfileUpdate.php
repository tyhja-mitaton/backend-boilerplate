<?php

namespace app\modules\mails\models\TelegramSendingProfile;

use app\modules\mails\models\enums\MessageButtonsEnum;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\profiles\models\Profile;

class TelegramSendingProfileUpdate extends TelegramSendingProfile
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['telegram_sending_id', 'profile_id', 'status'], 'required'],
            [['telegram_sending_id', 'profile_id', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['profile_id'], 'exist', 'skipOnError' => true, 'targetClass' => Profile::class, 'targetAttribute' => ['profile_id' => 'id']],
            [['telegram_sending_id'], 'exist', 'skipOnError' => true, 'targetClass' => TelegramSending::class, 'targetAttribute' => ['telegram_sending_id' => 'id']],
        ];
    }
}
