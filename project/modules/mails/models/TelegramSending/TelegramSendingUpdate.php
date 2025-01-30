<?php

namespace app\modules\mails\models\TelegramSending;

use app\modules\mails\models\enums\MessageButtonsEnum;
use app\modules\profiles\models\Profile;

class TelegramSendingUpdate extends TelegramSending
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['text', 'status', 'event'], 'required'],
            [['text'], 'string'],
            [['status', 'event', 'auto_sending_period'], 'integer'],
            [['created_at', 'updated_at', 'sending_at'], 'safe'],
            [['title'], 'string', 'max' => 255],
            [['profile_ids'], 'in', 'range' => Profile::find()->select(['id'])->column(), 'allowArray' => true],
            ['buttons', 'in', 'range' => MessageButtonsEnum::values(), 'allowArray' => true],
        ];
    }
}
