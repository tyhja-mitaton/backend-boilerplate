<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class MyPoll extends Command
{
    const TYPE = 'my_poll';
    protected string $text = 'Дорогой участник, у тебя есть возможность увеличить шансы на победу! А для этого мы предлагаем поделиться своим мнением об акции «Счастье быть вместе»  и получить дополнительно 2 ПетКоина, ответив на несколько вопросов!';
    protected array $buttons = [
        [['text' => 'Пройти опрос', 'callback_data' => 'poll_question1']],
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