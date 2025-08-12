<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class MainMenu extends Command
{
    use UtilsTrait;

    const TYPE = 'main_menu';
    protected string $text = 'Спасибо, что вы с нами!
Чтобы получить шанс стать обладателем призов, загрузите, пожалуйста, фото чека  с покупкой или номер интернет-заказа. Каждая покупка или интернет-заказ увеличат ваши шансы на выигрыш!

Чтобы посмотреть статус уже загруженных чеков/номеров интернет-заказов, нажмите «Мои чеки»/«Мои номера заказов».
Если что-то идет не по плану, вы можете обратиться к специалистам — они вам точно помогут.';
    protected array $buttons = [
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'Зарегистрировать чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
        [['text' => 'Зарегистрировать номер интернет заказа', 'callback_data' => 'purchase_add']],
        [['text' => 'Мои чеки', 'web_app' => ['url' => '{{receiptMiniAppUrl}}']]],
        [['text' => 'Мои номера интернет заказов', 'callback_data' => 'my_purchases']],
//        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Мои призы', 'web_app' => ['url' => '{{receiptMiniAppUrl}}']]],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
    ];
    private $frontendUrl;
    private array $templates;

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to(['/docs/rules.pdf'], 'https'),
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
        $this->buttons = $body['buttons'];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}