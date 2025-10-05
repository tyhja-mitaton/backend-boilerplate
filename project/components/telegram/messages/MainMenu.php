<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class MainMenu extends Command
{
    use UtilsTrait;

    const TYPE = 'main_menu';
    protected string $text = 'Рады, что вы с нами!
Отправьте, пожалуйста, фото чека с покупкой, чтобы его зарегистрировать.

Чтобы посмотреть статус уже загруженных чеков, жмите «Мои чеки». 
Если что-то идет не по плану, обратитесь в техническую поддержку.';
    protected array $buttons = [
        [['text' => 'Частые вопросы', 'callback_data' => 'faq_welcome']],
        [['text' => 'За покупками в АШАН', 'url' => 'https://www.auchan.ru']],
        [['text' => 'Зарегистрировать чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        [['text' => 'Мои чеки', 'web_app' => ['url' => '{{receiptMiniAppUrl}}']]],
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

        if (Receipt::find()->where(['profile_id' => $this->telegram->profile->id, 'status' => Receipt::STATUS_APPROVED])->count() > 0
            && empty($this->telegram->profile->avatar)
        ) {
            $this->buttons[] = [['text' => 'Стать претендентом на получение Специального Приза', 'callback_data' => 'add_screen']];
        }

        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}