<?php

namespace app\components\telegram;

use app\modules\prizes\models\Prize;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\db\Exception;

class SendPrizes extends Command
{

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    private function send(): string|ServerResponse
    {
        $prizes = Prize::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $this->telegram->profile->id])->all();
        if (!empty($prizes)) {
            $return = '';
            $countPrizes = count($prizes);
            $currentPrizes = 0;
            foreach ($prizes as $prize) {  /** @var Prize $prize */
                $currentPrizes++;
                $this->telegram->templates['typePrize'] = Prize::CATEGORY_MAP_TELEGRAM_BOT[$prize->category];
                $this->telegram->templates['prizeName'] = Prize::TYPE_MAP_TELEGRAM_BOT[$prize->type];
                $buttons = [];
                if ($currentPrizes !== $countPrizes) {
                    $buttons = ['buttons' => []];
                }
                $return = (new SendMessage($this->telegram))->execute('my_prizes', '', $buttons);
            }
            return $return;
        }

        return (new SendMessage($this->telegram))->execute('my_prizes_empty');
    }
}