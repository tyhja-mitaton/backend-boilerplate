<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class PromoNotStart extends Command
{
    const TYPE = 'promo_not_start';
    protected string $text = 'Добрый день! Добро пожаловать в наш чат-бот. Акция ещё не началась. Дата начала акции: 6 октября 2025';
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