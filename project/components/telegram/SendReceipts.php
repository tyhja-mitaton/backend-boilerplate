<?php

namespace app\components\telegram;

use app\modules\receipts\models\Receipt;
use yii\db\Exception;
use Longman\TelegramBot\Entities\ServerResponse;

class SendReceipts extends Command
{

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     */
    private function send(): ServerResponse
    {
        $checking = Receipt::find()->where(['status' => Receipt::STATUS_CHEKING, 'profile_id' => $this->telegram->profile->id])->count();
        $approved = Receipt::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $this->telegram->profile->id])->count();
        $rejected = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $this->telegram->profile->id])->count();

        $body = [
            'text' => 'Здесь возможно увидеть все загруженные чеки и узнать их статус 💫
(на проверке, принят, отклонен).

Помните, что чем больше чеков загружено - тем выше ваши шансы получить приз!

На проверке: ' . $checking . '
Принято: ' . $approved . '
Отклонено: ' . $rejected . '

Причина отклонения по кнопке  👉  “Отклоненные чеки”',
            'buttons' => [
                [
                    ['text' => 'Вернуться в меню', 'callback_data' => 'main_menu'],
                    ['text' => 'Отклоненные чеки', 'callback_data' => 'reject_receipts']
                ],
            ],
        ];
        return (new SendMessage($this->telegram))->execute('my_receipts', '', $body);
    }
}