<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use yii\helpers\Json;

abstract class Command
{
    protected Telegram $telegram;
    protected string $text;
    protected array $buttons = [];
    protected $chatId;
    const TYPE = null;

    public function __construct(Telegram $telegram)
    {
        $this->telegram = $telegram;
    }
    public abstract function execute(...$params);

    protected function sendMessage()
    {
        return $this->telegram->request('sendMessage', [
            'chat_id' => $this->chatId,
            'text' => $this->text,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => $this->buttons
            )),
        ]);
    }

    protected function sendPhoto($url)
    {
        return $this->telegram->request('sendPhoto', [
            'chat_id' => $this->chatId,
            "caption" => $this->text,
            'photo' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => $this->buttons
            )),
        ]);
    }

    protected function sendSticker($url)
    {
        return $this->telegram->request('sendSticker', [
            'chat_id' => $this->chatId,
            'sticker' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => $this->buttons
            )),
        ]);
    }

    protected function sendVideo($url)
    {
        return $this->telegram->request('sendVideo', [
            'chat_id' => $this->chatId,
            "caption" => $this->text,
            'video' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode([
                'inline_keyboard' => $this->buttons
            ]),
        ]);
    }

    protected function sendFile($url)
    {
        return $this->telegram->request('sendDocument', [
            'chat_id' => $this->chatId,
            "caption" => $this->text,
            'document' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => $this->buttons
            )),
        ]);
    }
}