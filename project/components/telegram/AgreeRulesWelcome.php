<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class AgreeRulesWelcome extends Command
{
    use UtilsTrait;
    protected string $text = 'Для участия в акции нужно согласиться с <a href="{{docsLinkRules}}">правилами акции</a> и дать <a href="{{docsLinkUserAgreement}}">согласие на обработку персональных данных</a>.';
    protected array $buttons = [
        [['text' => 'За покупками в Магнит', 'url' => 'https://magnit.ru/']],
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Согласен с правилами и обработкой перс. данных', 'callback_data' => 'agreement']],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
        [['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
    ];
    private $frontendUrl;
    private array $templates = [];

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to(['/docs/rules_magnit.pdf'], 'https'),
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
        $this->text = $body['text'];
        $this->buttons = $body['buttons'];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest('agree_rules_welcome', $body, $telegramResponse);

        return $telegramResponse;
    }
}