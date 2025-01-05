<?php

namespace app\components\telegram;

use app\modules\receipts\models\Receipt;
use yii\db\Exception;
use Longman\TelegramBot\Entities\ServerResponse;

class SendRejectReceipts extends Command
{
    const TYPE = 'my_reject_receipts';
    protected string $text = 'Список отклоненных чеков';
    protected array $buttons = [
        [['text' => 'Вернуться назад', 'callback_data' => 'my_receipts']],
    ];

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     */
    private function send(): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        $rejecteds = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $this->telegram->profile->id])->all();
        $this->text = '';
        if (count($rejecteds)) {
            foreach ($rejecteds as $rejected) {
                $date = date('d.m.Y', strtotime($rejected->created_at));
                $this->text .= "{$date} - {$rejected->reject_reason}\n";
            }
        } else {
            $this->text = 'Нет отклоненных чеков';
        }
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}