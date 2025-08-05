<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptFnBad extends Command
{
    const TYPE = 'receipt_fn_bad';
    protected string $text = 'К сожалению, не удалось распознать номер фискального накопителя. Пожалуйста, проверьте формат (16 цифр), правильность написания ФН и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.';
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