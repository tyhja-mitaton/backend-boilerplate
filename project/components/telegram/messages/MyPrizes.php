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

class MyPrizes extends Command
{
    const TYPE = 'my-prizes';

    const TEXTS = [
        Prize::TYPE_SCALE => 'Добрый день!
Поздравляем Вас с выигрышем в промо-акции «Формула здоровья».

Вы стали обладателем Еженедельного приза - Напольные весы XIAOMI Mi Smart Scale 2.
Все условия получения Еженедельного призы мы отправим Вам на эл.почту, которая привязана к личному кабинету «Petshop.ru». 

Совершайте новые покупки и умножте свои шансы на получение Главного приза -  iPhone 16 Pro Max.',
        Prize::TYPE_POWERBANK => 'Добрый день!
Поздравляем Вас с выигрышем в промо-акции «Формула здоровья».
Вы стали обладателем Еженедельного приза - Внешний аккумулятор Xiaomi Fast Charge.
Все условия получения Еженедельного призы мы отправим Вам на эл.почту, которая привязана к личному кабинету «Petshop.ru». 

Совершайте новые покупки и умножте свои шансы на получение Главного приза -  iPhone 16 Pro Max. ',
        Prize::TYPE_IPHONE => 'Добрый день!
Поздравляем Вас с выигрышем в промо-акции «Формула здоровья».
Вы стали обладателем Главного приза - iPhone 16 Pro Max. 

Все условия получения Главного призы мы отправим Вам на эл.почту, которая привязана к личному кабинету «Petshop.ru». ',
    ];

    protected string $text = '';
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

        $this->text = self::TEXTS[$prize->type];

        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}