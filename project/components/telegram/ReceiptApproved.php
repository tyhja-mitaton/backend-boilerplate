<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptApproved extends Command
{
    protected string $text = 'Супер, чек проверен и принят! 
Это значит, что вы уже участвуете в акции.   
Чтобы увеличить шансы на получение приза , можно загрузить еще один чек. 
Уверены, вам обязательно повезет!';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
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
        $this->telegram->saveRequest('receipt_approved', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}