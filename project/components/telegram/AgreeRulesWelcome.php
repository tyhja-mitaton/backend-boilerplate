<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class AgreeRulesWelcome extends Command
{
    use UtilsTrait;

    const TYPE = 'agree_rules_welcome';
    const RULES_FILE = '/docs/auchan-rules.pdf';
    const IMAGE_PATH = '/images/message.jpg';
    const IMAGE_PROMO_PATH = '/images/promo_items.jpg';
    const IMAGE_PRIZES_PATH = '/images/prizes_ad.jpg';
    const IMAGE_PETCOINS_PATH = '/images/earn_petcoins.jpg';

    protected string $text = 'Для участия в акции нужно согласиться с <a href="{{docsLinkRules}}">правилами акции</a>.';
    protected array $buttons = [
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Согласен с правилами и обработкой перс. данных', 'callback_data' => 'agreement']],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
        //[['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
    ];
    private $frontendUrl;
    private array $templates = [];
    private string $extraText = "Добрый день! До получения приза остался всего один шаг!\n\nПокупайте товары-участники на любую сумму от 3-х штук в одном чеке.\nЗагружайте сюда чеки и воспользуйтесь шансом получить ценные призы!";

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to([self::RULES_FILE], 'https'),
            'docsLinkUserAgreement' => Url::to(['/docs/user-agreement_magnit.pdf'], 'https'),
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
        $telegramResponse = $this->sendPhoto(Url::to([self::IMAGE_PETCOINS_PATH, 't' => time()], 'https'));
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}