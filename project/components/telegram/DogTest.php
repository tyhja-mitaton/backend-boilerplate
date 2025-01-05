<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class DogTest extends Command
{
    use UtilsTrait;

    const TYPE = 'dog_test';
    const IMAGE_PATH = '/images/dog_test.jpg';
    protected string $text = '';
    protected array $buttons = [];

    private array $templates = [];
    const QUESTIONS = [
        [
            'text' => '1. Собака виляет хвостом, когда видит вас.',
            'answers' => [
                [['text' => 'а. Она рада вас видеть.', 'callback_data' => 'dog_test{{n}}_1']],
                [['text' => 'б. Она раздражена.', 'callback_data' => 'dog_test{{n}}_2']],
                [['text' => 'в. Она хочет играть.', 'callback_data' => 'dog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '2. Собака кладет голову вам на колени.',
            'answers' => [
                [['text' => 'а. Она хочет ласки.', 'callback_data' => 'dog_test{{n}}_1']],
                [['text' => 'б. Она устала', 'callback_data' => 'dog_test{{n}}_2']],
                [['text' => 'в. Она боится.', 'callback_data' => 'dog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '3. Собака наклоняет голову вбок, когда вы с ней говорите.',
            'answers' => [
                [['text' => 'а. Она пытается лучше понять вас.', 'callback_data' => 'dog_test{{n}}_1']],
                [['text' => 'б. Она готовится лаять.', 'callback_data' => 'dog_test{{n}}_2']],
                [['text' => 'в. Она хочет играть.', 'callback_data' => 'dog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '4. Собака лает, когда вы уходите из дома.',
            'answers' => [
                [['text' => 'а. Она испытывает тревогу разлуки.', 'callback_data' => 'dog_test{{n}}_1']],
                [['text' => 'б. Она хочет на улицу.', 'callback_data' => 'dog_test{{n}}_2']],
                [['text' => 'в. Она просто хочет поиграть.', 'callback_data' => 'dog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
    ];

    public function execute(...$params)
    {
        return $this->send($params[0], $params[1] ?? null);
    }

    private function send($questionNumber, $answerNumber): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        if($questionNumber > count(self::QUESTIONS)) {
            if(isset($answerNumber) && self::QUESTIONS[$questionNumber - 2]['correctAnswer'] == $answerNumber - 1) {
                $this->telegram->profile->updateCounters(['correct_answers_count' => 1]);
            }
            return (new TestResult($this->telegram))->execute('dog_test');
        }
        $question = self::QUESTIONS[$questionNumber - 1];
        $this->templates['n'] = $questionNumber + 1;
        $body = $this->contentProcessing(['text' => $question['text'], 'buttons' => $question['answers']]);
        $this->text = $body['text'];
        $this->buttons = $body['buttons'];
        if(isset($answerNumber) && self::QUESTIONS[$questionNumber - 2]['correctAnswer'] == $answerNumber - 1) {
            $this->telegram->profile->updateCounters(['correct_answers_count' => 1]);
        }
        if($questionNumber == 1) {
            $telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        } else {
            $telegramResponse = $this->sendMessage();
        }
        $this->telegram->saveRequest(self::TYPE . $questionNumber, $body, $telegramResponse);

        return $telegramResponse;
    }
}