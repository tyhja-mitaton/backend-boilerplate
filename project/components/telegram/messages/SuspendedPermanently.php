<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class SuspendedPermanently extends Command
{
    const TYPE = 'suspended_permanently';
    protected string $text = 'К сожалению, в течение всего срока проведения Акции  Вы были отстранены от регистрации чеков в порядке, указанном в п. 5.2 Правил, три раза подряд. Согласно п. 5.3. Вы отстраняетесь от дальнейшего участия в Акции.';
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