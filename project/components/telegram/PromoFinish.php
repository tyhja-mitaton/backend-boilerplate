<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class PromoFinish extends Command
{
    protected string $text = 'Добрый день! Спасибо, что заглянули, но период совершения покупки для участия в Акции завершился 24 ноября 2024 года.';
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
        $this->telegram->saveRequest('promo_finish', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}