<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class PromoNotStart extends Command
{
    const TYPE = 'promo_not_start';
    protected string $text = 'Здравствуйте! Добро пожаловать в наш чат-бот.
Акция «Формула здоровья» ещё не началась.
Акция начнется 18 августа 2025г. в 00:00:00.';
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
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}