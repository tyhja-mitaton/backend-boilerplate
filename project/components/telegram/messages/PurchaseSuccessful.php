<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class PurchaseSuccessful extends Command
{
    const TYPE = 'card_successful';

    protected string $text = 'Ваш номер заказа принят!
Нам необходимо его проверить.

Вы можете загрузить еще один номер заказа — так шансы на выигрыш вырастут вдвое!

Чтобы узнать статус проверки своего заказа, вернитесь в главное меню. ';

    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Загрузить ещё один номер заказа', 'callback_data' => 'purchase_add']],
        [['text' => 'Мои призы', 'callback_data' => 'my_prizes']],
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