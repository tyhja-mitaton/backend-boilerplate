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
    const RULES_FILE = '/docs/rules.pdf?v=1.0';

    protected string $text = 'Для участия в акции необходимо <a href="{{docsLinkRules}}">ознакомиться с правилами акции и дать согласие на обработку персональных данных</a>.';
    protected array $buttons = [
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Согласен с правилами и обработкой перс. данных', 'callback_data' => 'agreement']],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
        //[['text' => 'Перейти в личный кабинет на сайте', 'url' => '{{frontendUrl}}']],
    ];
    private $frontendUrl;
    private array $templates = [];

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to([self::RULES_FILE], 'https'),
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
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}