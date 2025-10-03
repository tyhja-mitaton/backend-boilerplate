<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeAuchan;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\db\Exception;
use yii\helpers\Url;

class PrizeNotification extends Command
{
    const TYPE = 'my-prizes';

    const IMAGES = [
        Prize::TYPE_COUPON => '/images/coupon.png',
        Prize::TYPE_DISH => '/images/dish.png',
        Prize::TYPE_MAIN_300000 => '/images/main.png',
    ];

    protected string $text = 'Для получения приза свяжитесь, пожалуйста, с Организатором Акции по акционной почте auchan@tma-draft.com';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];

    public function execute(...$params)
    {
        return $this->send($params[0]);
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    private function send($prizeId): bool|string|ServerResponse
    {
        $prize = Prize::findOne($prizeId);

        $this->chatId = $prize->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }

        $prizeImage = self::IMAGES[$prize->type];

        $telegramResponse = $this->sendPhoto(Url::to([$prizeImage, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}