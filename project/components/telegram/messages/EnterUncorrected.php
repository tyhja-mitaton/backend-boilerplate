<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class EnterUncorrected extends Command
{
    const TYPE = 'enter_uncorrected';

    const UNCORRECTED_TYPE_NAME = 'name';
    const UNCORRECTED_TYPE_EMAIL = 'email';
    const UNCORRECTED_TYPE_CITY = 'city';
    const UNCORRECTED_TYPE_PHONE = 'phone';

    const TEXTS = [
        self::UNCORRECTED_TYPE_NAME => 'Имя может содержать только русские строчные, заглавные буквы и пробелы. Например, Иван Иванов',
        self::UNCORRECTED_TYPE_EMAIL => 'Некорректно указана электронная почта. Пример электронной почты: abc123@example.ru',
        self::UNCORRECTED_TYPE_CITY => 'Город может содержать только русские строчные и заглавные буквы. Например, Москва',
        self::UNCORRECTED_TYPE_PHONE => 'Номер телефона должен быть в формате "9123456789". Например, 9181112233',
    ];

    protected string $text = 'Имя может содержать только русские строчные, заглавные буквы и пробелы. Например, Иван Иванов';
    protected array $buttons = [];

    public function execute(...$params)
    {
        return $this->send($params[0]);
    }

    private function send($uncorrectedType): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }

        $this->text = self::TEXTS[$uncorrectedType];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}