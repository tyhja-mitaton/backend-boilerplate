<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptFdWelcome extends Command
{
    protected string $text = 'Введите ФД (1-10 цифр в конце чека)';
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
        $this->telegram->saveRequest('receipt_fd_welcome', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}