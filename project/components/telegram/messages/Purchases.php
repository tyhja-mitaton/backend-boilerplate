<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\purchase\models\Purchase;
use Longman\TelegramBot\Entities\ServerResponse;

class Purchases extends Command
{
    const TYPE = 'my_purchases';
    protected string $text = '';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];

    public function execute(...$params)
    {
        return $this->send();
    }

    private function send(): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }

        /** @var Purchase $purchases */
        $purchases = Purchase::find()->where(['profile_id' => $this->telegram->profile->id])->all();
        if (empty($purchases)) {
            $this->text = 'У вас ещё нет покупок.';
        } else {
            /** @var Purchase $purchase */
            foreach ($purchases as $key => $purchase) {
                $this->text .= $key + 1 . '. ' . $purchase->number . '
';
            }
        }
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}