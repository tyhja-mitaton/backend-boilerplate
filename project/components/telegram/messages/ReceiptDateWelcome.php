<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptDateWelcome extends Command
{
    const TYPE = 'receipt_date_welcome';
    protected string $text = 'Введите дату покупки в формате дд.мм.гггг
(например: 10.08.2021)';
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