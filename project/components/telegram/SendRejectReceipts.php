<?php

namespace app\components\telegram;

use app\modules\receipts\models\Receipt;
use yii\db\Exception;
use Longman\TelegramBot\Entities\ServerResponse;

class SendRejectReceipts extends Command
{

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     */
    private function send(): ServerResponse
    {
        $rejecteds = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $this->telegram->profile->id])->all();
        $text = '';
        if (count($rejecteds)) {
            foreach ($rejecteds as $rejected) {
                $date = date('d.m.Y', strtotime($rejected->created_at));
                $text .= "{$date} - {$rejected->reject_reason}\n";
            }
        } else {
            $text = 'Нет отклоненных чеков';
        }
        $body = [
            'text' => $text,
            'buttons' => [
                [['text' => 'Вернуться назад', 'callback_data' => 'my_receipts']],
            ],
        ];

        return (new SendMessage($this->telegram))->execute('my_reject_receipts', '', $body);
    }
}