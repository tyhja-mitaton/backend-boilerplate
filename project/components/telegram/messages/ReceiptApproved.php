<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptApproved extends Command
{
    use UtilsTrait;

    const TYPE = 'receipt_approved';
    const IMAGE_PATH = '/images/success.webm';

    public array $templates = [];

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
        $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
        $buttons = $body['buttons']; $this->buttons = [];
        $this->sendSticker(\Yii::$app->params['telegram']['stickerReceiptApproved']);//Url::to([self::IMAGE_PATH], 'https')
        $this->buttons = $buttons;
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $buttons], $telegramResponse);

        return $telegramResponse;
    }
}