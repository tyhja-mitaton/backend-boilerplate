<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptTimeWelcome extends Command
{
    protected string $text = 'Введите время покупки в формате --:-- (например: 15:45)';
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
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest('receipt_time_welcome', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}