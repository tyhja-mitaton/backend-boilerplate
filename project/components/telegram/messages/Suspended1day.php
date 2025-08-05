<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class Suspended1day extends Command
{
    protected string $text = 'К сожалению, Вы загрузили {{receiptLimit}} неверных чеков подряд. В соответствии с п.5.2. Настоящих правил Акции возможность их дальнейшей регистрации  приостанавливается на 24 часа.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];
    const TYPE = 'suspended_1day';
    const RECEIPT_LIMIT = 10;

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
        $this->text = str_replace('{{receiptLimit}}', self::RECEIPT_LIMIT, $this->text);
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}