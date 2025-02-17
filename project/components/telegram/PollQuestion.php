<?php

namespace app\components\telegram;

use app\modules\poll\models\PollReport;
use Longman\TelegramBot\Entities\ServerResponse;

class PollQuestion extends Command
{
    const TYPE = 'poll_question';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];

    const QUESTIONS = [
        '1. Что у тебя вызывает интерес к таким программам?',
        '2. Как ты думаешь, почему люди не принимают участие в программах?',
        '3. Какие призы тебя привлекают к участию в акциях?',
        '4. Откуда вы узнали о данной программе?',
        'Спасибо за прохождение опроса, твоё мнение очень важно для нас.'
    ];

    public function execute(...$params)
    {
        return $this->send($params[0], $params[1]);
    }

    private function send($questionNumber, $answer): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        if($questionNumber < count(self::QUESTIONS)) {
            $this->buttons = [];
        } else {
            $this->telegram->profile->updateCounters(['petcoin_count' => 2]);
        }
        if(!empty($answer) && $questionNumber <= count(self::QUESTIONS)) {
            PollReport::create(self::QUESTIONS[$questionNumber - 2], $answer, $this->telegram->profile->id);
        }
        $this->text = self::QUESTIONS[$questionNumber - 1];

        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE  . $questionNumber, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}