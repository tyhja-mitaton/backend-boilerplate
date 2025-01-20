<?php

namespace app\modules\mails\models\TelegramSending;

use app\modules\profiles\models\Profile;

class TelegramSendingUpdate extends TelegramSending
{
    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['text', 'status'], 'required'],
            [['text'], 'string'],
            [['status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['title', 'event_type'], 'string', 'max' => 255],
            ['profile_ids', 'in', 'range' => Profile::find()->select(['id'])->column(), 'allowArray' => true],
        ];
    }
}
