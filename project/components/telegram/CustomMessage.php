<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class CustomMessage extends Command
{
    const TYPE = 'custom_message';
    protected string $text = '';
    protected array $buttons = [];

    public function execute(...$params)
    {
        return $this->send($params[0], $params[1]);
    }

    private function send($text, $telegramId): bool|string|ServerResponse
    {
        $this->chatId = $telegramId;
        if (!$this->chatId) {
            return false;
        }
        $this->text = $text;
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}