<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class AddScreenSuccess extends Command
{
    const TYPE = 'add_screen_success';
    protected string $text = 'Скрин успешно загружен. Спасибо за участие в акции!';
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