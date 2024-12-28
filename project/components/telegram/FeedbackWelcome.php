<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class FeedbackWelcome extends Command
{
    protected string $text = 'Мы любим решать задачки и с радостью вам поможем.  
Напишите здесь вопрос, и мы тут же начнем с ним работать.    
Если вы попали сюда случайно, можно вернуться на шаг назад или выйти в главное меню.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome'], ['text' => 'Назад', 'callback_data' => 'main_menu']],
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
        $this->telegram->saveRequest('feedback_welcome', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}