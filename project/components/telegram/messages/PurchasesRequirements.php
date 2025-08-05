<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class PurchasesRequirements extends Command
{
    const TYPE = 'add_purchase';
    protected string $text = 'Пожалуйста, ознакомьтесь с требованиями к заказу.
Номер должен быть 9-значным. 
В заказе должны быть любые рационы Royal Canin (кроме ветеринарных диет) на сумму от 3 000 рублей, которые участвуют в акции.
Покупка должна быть осуществлена в период проведения акции — с 18 августа по 30 сентября 2025 г.

Проверьте, пожалуйста, условия, и ждем вас снова!';
    protected array $buttons = [
        [['text' => 'Зарегистрировать номер интернет заказа', 'callback_data' => 'purchase_add']],
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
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