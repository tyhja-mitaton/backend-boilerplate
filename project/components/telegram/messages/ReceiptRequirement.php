<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class ReceiptRequirement extends Command
{
    const TYPE = 'receipt_requirement';
    const IMAGE_PATH = '/images/promo_items.jpg';

    protected string $text = 'Пожалуйста, ознакомьтесь с требованиями к чеку.
На нем обязательно должен быть QR-код.

В чеке должны быть любые рационы Royal Canin (кроме ветеринарных диет) на сумму от 1 000 рублей,  которые участвуют в акции.
Покупка должна быть осуществлена в период проведения акции — с 18 августа по 30 сентября 2025 г.

Проверьте, пожалуйста, условия, и ждем вас снова!';
    protected array $buttons = [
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
        $telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}