<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class ReceiptRequirement extends Command
{
    const TYPE = 'receipt_requirement';
    const IMAGE_PATH = '/images/promo_items.jpg';

    protected string $text = 'Это скучно, но у нас есть правила, а точнее, требования к чеку. На нем обязательно должен быть QR-код.
     
    В чеке должна быть продукция*, купленная с 15 января по 21 февраля 2025 года: 
    ✅в торговой сети «АШАН», «АТАК»; 
    ✅на сайте www.auchan.ru; 
    ✅в мобильном приложении «Мой АШАН»; 
    ✅на сайте https://kuper.ru; 
    ✅в мобильном приложении «Купер».';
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