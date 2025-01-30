<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class CustomMessage extends Command
{
    use UtilsTrait;

    const TYPE = 'custom_message';
    protected string $text = '';
    protected array $buttons = [];

    private array $templates = [];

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
        $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
        $this->text = empty($text) ? $body['text'] : $text;
        $this->buttons = empty($buttons) ? $body['buttons'] : $buttons;
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }

    public function setButtons(array $buttons = []): void
    {
        $this->buttons = $buttons;
    }
}