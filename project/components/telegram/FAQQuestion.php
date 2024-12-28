<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class FAQQuestion extends Command
{
    protected string $text = 'Текст';
    protected array $buttons = [
        [
            ['text' => 'Назад', 'callback_data' => 'faq_welcome'],
            ['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']
        ],
    ];

    public function execute(...$params)
    {
        return $this->send($params[0]);
    }

    private function send($questionNumber): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        $question = FAQWelcome::$questions[$questionNumber - 1];
        $this->text = $question[1];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest('faq_question' . $questionNumber, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}