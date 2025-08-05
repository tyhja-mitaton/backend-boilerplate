<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class PromoFinish extends Command
{
    const TYPE = 'promo_finish';
    protected string $text = 'Привет! Спасибо, что заглянули, но период совершения покупки для участия в Акции завершился 30 сентября 2025 года в 23:59:00.';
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