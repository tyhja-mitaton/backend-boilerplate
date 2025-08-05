<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class Welcome extends Command
{
    const TYPE = 'welcome';
    const IMAGE_PATH = '/images/welcome.png';
    protected string $text = 'Добро пожаловать, у нас проходит новая акция!

Чтобы получить шанс стать обладателем призов  достаточно с 18 августа по 30 сентяюря 2025 года купить рационы ROYAL CANIN на сумму от 3 0000 рублей в интернет-магазине Petshop или от 1 000 рублей в розничном магазине Petshop, и загрузить сюда чеки или номера заказов.';
    protected array $buttons = [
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
        $telegramResponse = $this->sendPhoto((Url::to([self::IMAGE_PATH], 'https')));;
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}