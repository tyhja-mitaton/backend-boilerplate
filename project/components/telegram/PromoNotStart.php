<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class PromoNotStart extends Command
{
    protected string $text = 'Добрый день! 
Добро пожаловать в наш чат-бот. 
Акция ещё не началась.   
Дата начала акции: 1 октября 2024 года.';
    protected array $buttons = [];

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
        $this->telegram->saveRequest('promo_not_start', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}