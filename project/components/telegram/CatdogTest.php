<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class CatdogTest extends Command
{
    use UtilsTrait;

    const TYPE = 'catdog_test';
    const IMAGE_PATH = '/images/catdog_test.jpg';
    protected string $text = '';
    protected array $buttons = [];

    private array $templates = [];
    const QUESTIONS = [
        [
            'text' => '1. Кошка трет голову о вашу руку, а собака в этот момент кладет голову вам на колени.',
            'answers' => [
                [['text' => 'а. Оба питомца показывают привязанность и хотят вашего внимания.', 'callback_data' => 'catdog_test{{n}}_1']],
                [['text' => 'б. Кошка собирается метить территорию, а собака устала.', 'callback_data' => 'catdog_test{{n}}_2']],
                [['text' => 'в. Кошка и собака хотят, чтобы их погладили.', 'callback_data' => 'catdog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '2. Кошка мурлычет, когда вы гладите её, а собака виляет хвостом.',
            'answers' => [
               [['text' => 'а. Оба питомца счастливы и чувствуют себя комфортно.', 'callback_data' => 'catdog_test{{n}}_1']],
                [['text' => 'б. Кошка хочет есть, а собака хочет на улицу.', 'callback_data' => 'catdog_test{{n}}_2']],
                [['text' => 'в. Кошка не в восторге от того, что её гладят, а собака показывает агрессию.', 'callback_data' => 'catdog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '3. Собака наклоняет голову вбок, когда слышит ваши слова, а кошка медленно моргает, смотря на вас.',
            'answers' => [
                [['text' => 'а. Оба питомца показывают доверие и интерес к вам.', 'callback_data' => 'catdog_test{{n}}_1']],
                [['text' => 'б. Собака готовится лаять, а кошка устала.', 'callback_data' => 'catdog_test{{n}}_2']],
                [['text' => 'в. Оба питомца просто играют.', 'callback_data' => 'catdog_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '4. Кошка выгибает спину, а собака лает, когда вы уходите из дома.',
            'answers' => [
                [['text' => 'а. Кошка напугана, а собака испытывает тревогу разлуки.', 'callback_data' => 'catdog_test{{n}}_1']],
                [['text' => 'б. Кошка счастлива, а собака просто хочет на улицу.', 'callback_data' => 'catdog_test{{n}}_2']],
                [['text' => 'в. Кошка потягивается, а собака хочет поиграть.', 'callback_data' => 'catdog_test{{n}}_3']],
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
            return (new TestResult($this->telegram))->execute('catdog_test');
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