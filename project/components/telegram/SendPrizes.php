<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeAuchan;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\db\Exception;
use yii\helpers\Url;

class SendPrizes extends Command
{
    use UtilsTrait;
    protected string $text = 'Для получения приза свяжитесь, пожалуйста, с организатором акции по акционной почте auchan@tma-draft.com';
    protected array $buttons = [
        [['text' => 'Перейти в личный кабинет на сайте', 'callback_data' => 'callback_data', 'url' => '{{frontendUrl}}']],
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];
    private $frontendUrl;
    private array $templates = [];
    const TYPE = 'my_prizes';
    const TYPE_EMPTY = 'my_prizes_empty';
    const IMAGE_PRIZE_WEEK_PHOTO = '/images/prize_week_photo.jpg';
    const IMAGE_PRIZE_WEEK_MOVIE = '/images/prize_week_movie.jpg';
    const IMAGE_PRIZE_MAIN = '/images/prize_main.jpg';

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
                //$this->templates['typePrize'] = Prize::CATEGORY_MAP_TELEGRAM_BOT[$prize->category];
                //$this->templates['prizeName'] = Prize::TYPE_MAP_TELEGRAM_BOT[$prize->type];
                $this->buttons = [];
                if ($currentPrizes !== $countPrizes) {
                    $this->buttons = ['buttons' => []];
                }
                $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
                $this->text = $body['text'];
                $this->buttons = $body['buttons'];
                //$return = $this->sendMessage();
                $prizePhoto = match ($prize->type) {
                    PrizeAuchan::PRIZE_PHOTO => self::IMAGE_PRIZE_WEEK_PHOTO,
                    PrizeAuchan::PRIZE_MOVIE => self::IMAGE_PRIZE_WEEK_MOVIE,
                    PrizeAuchan::PRIZE_100K => self::IMAGE_PRIZE_MAIN,
                };
                $return = $this->sendPhoto(Url::to([$prizePhoto, 't' => time()], 'https'));
                $this->telegram->saveRequest(self::TYPE, $body, $return);
            }
            return $return;
        }
        $this->text = 'К сожалению, у Вас еще нет призов, но Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! Уверены, Вам обязательно повезет!💫';
        $this->buttons = [
            [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        ];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE_EMPTY, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}