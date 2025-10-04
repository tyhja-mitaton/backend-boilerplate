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

    const FILE_GUIDE = '/docs/guide.pdf';

    const IMAGES = [
        Prize::TYPE_COUPON => '/images/coupon.png',
        Prize::TYPE_DISH => '/images/dish.png',
        Prize::TYPE_MAIN_300000 => '/images/main.png',
    ];

    protected string $text = 'Для получения приза свяжитесь, пожалуйста, с Организатором Акции по акционной почте auchan@tma-draft.com';

    protected string $textGuide = 'Для начисления баллов на карту лояльности сети «АШАН» напишите, пожалуйста,  Организаторам Акции на акционную почту auchan@tma-draft.com. В письме укажите ваш ID Telegram и номер карты лояльности "АШАН". Баллы будут начислены автоматически до 06 декабря 2025 года без ответа на ваше письмо. В случае возникновения вопросов обращайтесь в техподдержку акции.

Что бы узнать ID перейдите по ссылке https://t.me/userinfobot в чат-бот, начните с ним диалог, и после он пришлет Ваш ID.';

    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Правила для получения специального приза', 'callback_data' => 'rules_for_special_prize']],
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

        if ($prize->type == Prize::TYPE_COUPON) {
            $this->text = "";
            $buttons = $this->buttons;
            $this->buttons = [];
            $this->sendPhoto(Url::to([$prizeImage, 't' => time()], 'https'));
            $this->sendFile(Url::to([self::FILE_GUIDE, 't' => time()], 'https'));
            $this->text = $this->textGuide;
            $this->buttons = $buttons;
            $telegramResponse = $this->sendMessage();
        } else {
            $telegramResponse = $this->sendPhoto(Url::to([$prizeImage, 't' => time()], 'https'));
        }
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}