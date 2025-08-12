<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class FeedbackWelcome extends Command
{
    const TYPE = 'feedback_welcome';
    protected string $text = 'Техподдержка готова вам помочь.

<b>Оставьте здесь свой вопрос, и мы сразу же начнем работать над решением вашей проблемы.</b>gi

Если вы попали сюда случайно, можно вернуться на шаг назад или выйти в главное меню.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu'], ['text' => 'Назад', 'callback_data' => 'main_menu']],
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