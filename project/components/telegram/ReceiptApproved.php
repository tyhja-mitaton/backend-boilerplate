<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;
use yii\helpers\Json;

class ReceiptApproved extends Command
{
    const TYPE = 'receipt_approved';
    const IMAGE_PATH = '/images/success.webm';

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
        $btns = $this->buttons; $this->buttons = [];
        $this->sendSticker(\Yii::$app->params['telegram']['stickerReceiptApproved']);//Url::to([self::IMAGE_PATH], 'https')
        $telegramResponse = $this->sendMessage();
        (new MyPetcoins($this->telegram))->execute($btns);
        //$telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $btns], $telegramResponse);

        return $telegramResponse;
    }
}