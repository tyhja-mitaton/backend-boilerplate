<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\db\Exception;

class SendPrizes extends Command
{
    use UtilsTrait;
    protected string $text = 'Поздравляем, Вы стали обладателем {{typePrize}} приза 
{{prizeName}} 
В течение ближайших дней с Вами свяжутся Организаторы Акции для уточнения деталей получения приза.';
    protected array $buttons = [
        [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'callback_data', 'url' => '{{frontendUrl}}']],
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];
    private $frontendUrl;
    private array $templates = [];

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);

        parent::__construct($telegram);
    }

    public function execute(...$params)
    {
        return $this->send();
    }

    /**
     * @throws Exception
     * @throws \Exception
     */
    private function send(): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        $prizes = Prize::find()->where(['status' => Receipt::STATUS_APPROVED, 'profile_id' => $this->telegram->profile->id])->all();
        if (!empty($prizes)) {
            $return = '';
            $countPrizes = count($prizes);
            $currentPrizes = 0;
            foreach ($prizes as $prize) {  /** @var Prize $prize */
                $currentPrizes++;
                $this->templates['typePrize'] = Prize::CATEGORY_MAP_TELEGRAM_BOT[$prize->category];
                $this->templates['prizeName'] = Prize::TYPE_MAP_TELEGRAM_BOT[$prize->type];
                $this->buttons = [];
                if ($currentPrizes !== $countPrizes) {
                    $this->buttons = ['buttons' => []];
                }
                $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
                $this->text = $body['text'];
                $this->buttons = $body['buttons'];
                $return = $this->sendMessage();
                $this->telegram->saveRequest('my_prizes', $body, $return);
            }
            return $return;
        }
        $this->text = 'К сожалению, у Вас еще нет призов, но Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! Уверены, Вам обязательно повезет!💫';
        $this->buttons = [
            [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        ];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest('my_prizes_empty', ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}