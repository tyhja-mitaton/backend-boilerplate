<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class SuccessConnect extends Command
{
    const TYPE = 'success_connect';
    protected string $text = 'Вы успешно связали учётную запись на сайте и в Telegram-боте.';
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
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}