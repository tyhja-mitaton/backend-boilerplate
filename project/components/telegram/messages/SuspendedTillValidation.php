<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class SuspendedTillValidation extends Command
{
    protected string $text = 'Вы загрузили {{receiptLimit}} неверных чеков подряд. В соответствии с п.5.1. Настоящих правил Акции направьте, пожалуйста, оригиналы кассовых чеков. Возможность их дальнейшей регистрации приостанавливается до момента предоставления оригиналов.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];
    const TYPE = 'suspended_till_validation';
    const RECEIPT_LIMIT = 30;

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