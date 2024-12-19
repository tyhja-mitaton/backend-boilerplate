<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class FeedbackFinish extends Command
{
    protected string $text = 'Спасибо, что обратились! Мы обязательно ответим в течение 24 часов.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']],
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
        $this->telegram->saveRequest('feedback_finish', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}