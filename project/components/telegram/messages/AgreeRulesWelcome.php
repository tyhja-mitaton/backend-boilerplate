<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class AgreeRulesWelcome extends Command
{
    use UtilsTrait;

    const TYPE = 'agree_rules_welcome';
    const RULES_FILE = '/docs/rules.pdf';
    const AGREEMENT_FILE = '/docs/agreement.pdf';

    const IMAGE_PATH = '/images/message.png';
    const IMAGE_PROMO_PATH = '/images/promo_items.png';
    const IMAGE_PRIZES_PATH = '/images/prizes_ad.png';

    protected string $text = 'Для участия в акции нужно согласиться с <a href="{{docsLinkRules}}">правилами акции</a>.';
    protected array $buttons = [
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Согласие на обработку персональных данных', 'url' => '{{docsLinkAgreement}}']],
        [['text' => 'Согласен с правилами акции', 'callback_data' => 'agreement']],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
        //[['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
    ];
    private $frontendUrl;
    private array $templates = [];
    private string $extraText = "Добрый день!  До получения призов остался всего один шаг!
Покупайте продукцию PEDIGREE®, CESAR®, CHAPPI™, PERFECT FIT™, NATURE’S TABLE™, WHISKAS®, SHEBA®, DREAMIES™, KITEKAT™ от 300 рублей. Загружайте сюда чеки и воспользуйтесь шансом получить ценные призы!";

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to([self::RULES_FILE, 't' => time()], 'https'),
            'docsLinkAgreement' => Url::to([self::AGREEMENT_FILE, 't' => time()], 'https'),
        ];
        parent::__construct($telegram);
    }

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
        $this->text = ''; $this->buttons = [];
        $this->sendPhoto(Url::to([self::IMAGE_PATH, 't' => time()], 'https'));
        $this->text = $this->extraText;
        $this->sendPhoto(Url::to([self::IMAGE_PROMO_PATH, 't' => time()], 'https'));
        $this->text = '';
        $this->sendPhoto(Url::to([self::IMAGE_PRIZES_PATH, 't' => time()], 'https'));
        $this->text = $body['text'];
        $this->buttons = $body['buttons'];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}