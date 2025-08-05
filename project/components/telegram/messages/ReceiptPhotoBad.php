<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptPhotoBad extends Command
{
    const TYPE = 'receipt_photo_bad';
    protected string $text = 'Что-то пошло не так😲
Давайте попробуем загрузить чек еще раз, формат загружаемого файла: jpeg, png, jpg, web, размер файла не должен превышать 10 Мб. 📚';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Попробовать ещё раз', 'callback_data' => 'register_receipt_photo']],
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