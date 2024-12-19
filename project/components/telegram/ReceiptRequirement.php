<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptRequirement extends Command
{
    protected string $text = 'Это скучно, но у нас есть правила, а точнее, требования к чеку. На нем обязательно должен быть QR-код.   
В чеке должна быть продукция под брендом Delicados, купленная в любых магазинах торговой сети «Магнит», на сайте magnit.ru и мобильном приложении «Мой Магнит»: 

NACHOS «НЕЖНЕЙШИЙ СЫР» 

NACHOS «ПИКАНТНАЯ САЛЬСА» С КУСОЧКАМИ ПЕРЦА ЧИЛИ
 
NACHOS «ЛОБСТЕР» С КУСОЧКАМИ ОЛИВОК
 
NACHOS ОРИГИНАЛЬНЫЕ NACHOS С КУСОЧКАМИ ОЛИВОК И ПАПРИКОЙ   

Покупка должна быть осуществлена в период проведения акции — с 1 октября по 24 ноября 2024 года.   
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
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest('receipt_requirement', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}