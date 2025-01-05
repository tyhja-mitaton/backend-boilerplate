<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class CatTest extends Command
{
    use UtilsTrait;

    const TYPE = 'cat_test';
    const IMAGE_PATH = '/images/cat_test.jpg';
    protected string $text = '';
    protected array $buttons = [];

    private array $templates = [];
    const QUESTIONS = [
        [
            'text' => '1. Кошка мурлычет, когда вы ее гладите',
            'answers' => [
                [['text' => 'а. Она счастлива и расслаблена.', 'callback_data' => 'cat_test{{n}}_1']],
                [['text' => 'б. Ей не нравится, что ее гладят.', 'callback_data' => 'cat_test{{n}}_2']],
                [['text' => 'в. Она хочет есть.', 'callback_data' => 'cat_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '2. Кошка трет голову о вашу руку или мебель.',
            'answers' => [
                [['text' => 'а. Она метит территорию.', 'callback_data' => 'cat_test{{n}}_1']],
                [['text' => 'б. Она показывает агрессию.', 'callback_data' => 'cat_test{{n}}_2']],
                [['text' => 'в. Она хочет, чтобы ее гладили.', 'callback_data' => 'cat_test{{n}}_3']],
            ],
            'correctAnswer' => 2,
        ],
        [
            'text' => '3. Кошка выгибает спину и шерсть на ней встает дыбом.',
            'answers' => [
                [['text' => 'а. Она испугана.', 'callback_data' => 'cat_test{{n}}_1']],
                [['text' => 'б. Она счастлива.', 'callback_data' => 'cat_test{{n}}_2']],
                [['text' => 'в. Она потягивается.', 'callback_data' => 'cat_test{{n}}_3']],
            ],
            'correctAnswer' => 0,
        ],
        [
            'text' => '4. Кошка пристально смотрит на вас и медленно моргает.',
            'answers' => [
                [['text' => 'а. Она показывает доверие и любовь.', 'callback_data' => 'cat_test{{n}}_1']],
                [['text' => 'б. Она готовится напасть.', 'callback_data' => 'cat_test{{n}}_2']],
                [['text' => 'в. Она устала.', 'callback_data' => 'cat_test{{n}}_3']],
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
            return (new TestResult($this->telegram))->execute('cat_test');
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