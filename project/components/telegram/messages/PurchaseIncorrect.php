<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class PurchaseIncorrect extends Command
{
    const TYPE = 'card_successful';

    protected string $text = 'Неверный номер заказа. Номер должен быть 9-значным.';

    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Зарегистрировать номер заказа еще раз', 'callback_data' => 'purchase_add']],
        [['text' => 'Требования к заказам', 'callback_data' => 'purchase_requirements']],
    ];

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