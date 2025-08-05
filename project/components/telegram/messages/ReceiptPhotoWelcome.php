<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptPhotoWelcome extends Command
{
    const TYPE = 'receipt_photo_welcome';
    protected string $text = 'Для участия в акции осталось совсем немного: просто загрузите фото чека.
               
На картинке должны быть видны адрес и ИНН магазина, дата и время совершения покупки, список покупок согласно правилам акции и QR-код.   

Уверены, у вас все получится!';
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
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}