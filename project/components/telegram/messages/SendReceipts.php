<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use app\modules\bots\models\bot\Telegram;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\db\Exception;

class SendReceipts extends Command
{
    use UtilsTrait;
    const TYPE = 'my_receipts';
    protected string $text = 'Здесь возможно увидеть все загруженные чеки и узнать их статус 💫
(на проверке, принят, отклонен).

Помните, что чем больше покупок Вы делаете, тем больше чеков можете загрузить, а значит ваши шансы на выигрыш вырастут!

На проверке: {{checkingReceiptsCount}}
Принято: {{acceptedReceiptsCount}}
Отклонено: {{declinedReceiptsCount}}

Узнать подробнее, почему некоторые чеки не приняты, можно здесь (кнопка «Отклоненные чеки»).';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Отклоненные чеки', 'callback_data' => 'reject_receipts']],
    ];
    private array $templates;

    public function __construct(Telegram $telegram) {
        $checking = Receipt::find()->where(['status' => Receipt::STATUS_CHEKING, 'profile_id' => $telegram->profile->id])->count();
        $approved = Receipt::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $telegram->profile->id])->count();
        $rejected = Receipt::find()->where(['status' => Receipt::STATUS_REJECTED, 'profile_id' => $telegram->profile->id])->count();
        $this->templates = [
            'checkingReceiptsCount' => $checking,
            'acceptedReceiptsCount' => $approved,
            'declinedReceiptsCount' => $rejected,
        ];
        parent::__construct($telegram);
    }

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     */
    private function send(): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
        $this->text = $body['text'];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}