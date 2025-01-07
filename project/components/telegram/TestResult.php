<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class TestResult extends Command
{
    const TYPE = 'test_result';
    protected string $text = '{{correctAnswerCount}} правильных ответов';
    protected array $buttons = [];

    public function execute(...$params)
    {
        return $this->send($params[0]);
    }

    private function send($testType): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        switch ($testType) {
            case 'cat_test': $this->text = match (true) {
                $this->telegram->profile->correct_answers_count >= 4 => '«Вы – настоящий эксперт по кошачьим» ({{correctAnswerCount}} правильных ответа)
Вы отлично понимаете язык вашей кошки, и она чувствует вашу заботу! Ваши усилия и внимание делают её жизнь счастливее, и она отвечает вам тем же.',
                $this->telegram->profile->correct_answers_count == 3 => '«Вы хорошо понимаете свою кошку»({{correctAnswerCount}} правильных ответа)
Вы замечаете многие сигналы, которые подаёт ваша кошка, но есть несколько моментов, которые стоит изучить. С каждым днём вы становитесь всё ближе, и ваша кошка это ценит.',
                $this->telegram->profile->correct_answers_count == 2 => '«Неплохо, но можно лучше» ({{correctAnswerCount}} правильных ответа)
Иногда вы не до конца понимаете поведение кошки, но это поправимо. Чуть больше наблюдательности и времени вместе, и вы лучше узнаете друг друга!',
                $this->telegram->profile->correct_answers_count <= 1 => '«Ваша кошка хочет быть ближе к вам» ({{correctAnswerCount}} правильный ответ)
Иногда вы можете уловить не все сигналы, которые подаёт ваша кошка, но это легко поправимо. Больше времени вместе и внимание к её поведению укрепят вашу связь!',
                default => $this->text,
            }; break;
           case 'dog_test': $this->text = match (true) {
               $this->telegram->profile->correct_answers_count >= 4 => '«Вы понимаете каждое движение своей собаки» ({{correctAnswerCount}} правильных ответа)
Ваш питомец чувствует себя комфортно, ведь вы прекрасно понимаете его сигналы! Ваша собака счастлива, зная, что вы всегда рядом.',
               $this->telegram->profile->correct_answers_count == 3 => '«Вы хороший друг для своей собаки»({{correctAnswerCount}} правильных ответа)
Иногда вы не всегда точно понимаете, что хочет сказать ваш питомец, но вы на верном пути. Ваше внимание и забота делают вашу связь ещё крепче.',
               $this->telegram->profile->correct_answers_count == 2 => '«Есть моменты, которые вы могли бы улучшить» ({{correctAnswerCount}} правильных ответа)
Ваше понимание собаки может быть лучше, но это легко исправить! Чуть больше внимания к её сигналам, и ваша дружба станет ещё сильнее.',
               $this->telegram->profile->correct_answers_count <= 1 => '«Ваша собака хочет быть ближе к вам» ({{correctAnswerCount}} правильный ответ)
Вы замечаете нюансы поведения питомца — но, возможно, не все. Ничего страшного! Внимание, терпение и забота помогут вам лучше понять вашу собаку и сделают вас ближе.',
               default => $this->text,
           }; break;
           case 'catdog_test': $this->text = match (true) {
                $this->telegram->profile->correct_answers_count >= 4 => '«Вы прекрасно понимаете своих питомцев» ({{correctAnswerCount}} правильных ответа)
Ваши кошка и собака чувствуют вашу заботу и внимание, и вы отлично понимаете их сигналы! Они благодарны вам за то, что вы всегда рядом и уделяете им время.',
                $this->telegram->profile->correct_answers_count == 3 => '«Вы хороший друг для своих питомцев»({{correctAnswerCount}} правильных ответа)
Вы замечаете многие сигналы, которые подают ваши питомцы, но иногда возникают моменты, которые требуют чуть больше понимания. Продолжайте уделять им внимание, и они ответят вам ещё большей привязанностью!',
                $this->telegram->profile->correct_answers_count == 2 => '«Вы на правильном пути к пониманию своих питомцев» ({{correctAnswerCount}} правильных ответа)
Ваше понимание питомцев уже на хорошем уровне, но иногда они хотят донести что-то важное, и это не должно оставаться незамеченным. Чуть больше наблюдательности — и ваши питомцы будут счастливы ещё больше!',
                $this->telegram->profile->correct_answers_count <= 1 => '«Ваши питомцы хотят быть ближе к вам» ({{correctAnswerCount}} правильный ответ)
Иногда, некоторые нюансы их поведения могут оставаться для вас загадкой, но это отличная возможность для роста вашей дружбы. Больше времени и внимания помогут вам наладить более глубокую связь!',
                default => $this->text,
            }; break;
        }

        $this->text = str_replace('{{correctAnswerCount}}', $this->telegram->profile->correct_answers_count, $this->text);
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);
        $this->telegram->profile->updateCounters(['petcoin_count' => 5]);
        $this->telegram->profile->updateAttributes(['is_test_passed' => 1]);
        $this->text = "Отлично!\nТеперь вы еще больше знаете о вашем питомце!\n5 Петкоинов ваши!";
        $this->sendMessage();
        (new MyPetcoins($this->telegram))->execute();


        return $telegramResponse;
    }
}