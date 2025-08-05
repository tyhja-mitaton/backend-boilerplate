<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptApproved extends Command
{
    const TYPE = 'receipt_approved';
    const IMAGE_PATH = '/images/success.webm';

    protected string $text = 'Ваш чек проверен и принят! Это значит, что вам будут гарантировано начислены 150 бонусов Petshop, а так же вы уже участвуете в розыгрыше классных призов.
Не пропустите розыгрыш! Он проходит еженедельно в период с 18 августа по 30 сентября 2025 г., где разыгрываются напольные весы XIAOMI и внешние аккумулятора Xiaomi!После 30 сентября среди всех участников будут разыгран суперприз –Робот-пылесос iPhone 16 Pro Max!
Победители будут опубликованы на сайте интернет-магазина Petshop.ru на сайте _____________
Желаем удачи!';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
        [['text' => 'Мои призы', 'callback_data' => 'my_prizes']],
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
        //$telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $btns], $telegramResponse);

        return $telegramResponse;
    }
}