<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class ReceiptRequirement extends Command
{
    const TYPE = 'receipt_requirement';

    const IMAGE_PATH = '/images/requirement.png';

    protected string $text = 'Это скучно, но у нас есть правила, а точнее, требования к чеку. На нем обязательно должен быть QR-код.   

В чеке должна быть продукция PEDIGREE®, CESAR®, CHAPPI™, PERFECT FIT™, NATURE’S TABLE™, WHISKAS®, SHEBA®, DREAMIES™, KITEKAT™, купленная с 6 октября по 6 ноября 2025 года: 
✅в торговой сети «АШАН» и «АТАК»; 
✅на сайте www.auchan.ru 
✅на сайте https://kuper.ru    
   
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