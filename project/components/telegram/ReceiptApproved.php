<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;
use yii\helpers\Json;

class ReceiptApproved extends Command
{
    const TYPE = 'receipt_approved';
    const IMAGE_PATH = '/images/success.jpg';

    protected string $text = 'Поздравляем, ваш чек прошел модерацию!';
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
        //$this->sendSticker(Url::to(['/images/success.webm'], 'https'));
        $telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }

    private function sendSticker($url)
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
}