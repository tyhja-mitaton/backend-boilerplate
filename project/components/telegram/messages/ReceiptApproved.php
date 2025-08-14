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

    protected string $text = 'Ваш чек проверен и принят! Это значит, что вам будут гарантировано начислены 150 бонусов Petshop, а так же вы уже участвуете в розыгрыше классных призов.
Не пропустите розыгрыш! Он проходит еженедельно в период с 18 августа по 30 сентября 2025 г., где разыгрываются напольные весы XIAOMI и внешние аккумуляторы Xiaomi! После 30 сентября среди всех участников будет разыгран суперприз – iPhone 16 Pro Max!
Победители будут опубликованы на сайте интернет-магазина Petshop.ru на сайте https://www.petshop.ru/selection/Royal_Canin_Prize_Draw/
Желаем удачи!';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Загрузить ещё один чек', 'callback_data' => 'main_menu']],
        [['text' => 'Мои призы', 'web_app' => ['url' => '{{receiptMiniAppUrl}}']]],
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