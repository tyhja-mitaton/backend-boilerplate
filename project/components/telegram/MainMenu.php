<?php

namespace app\components\telegram;

use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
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
        [['text' => 'За покупками в АШАН', 'url' => '{{frontendUrl}}']],
        [['text' => 'За покупками в КУПЕР АШАН', 'url' => '{{auchanKuperUrl}}']],
        [['text' => 'Зарегистрировать чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
        [['text' => 'Пройти тест', 'callback_data' => 'my_test']],
        [['text' => 'Правила акции', 'url' => '{{docsLinkRules}}']],
        //[['text' => 'Призы', 'callback_data' => 'my_prizes']],
        [['text' => 'Мои чеки', 'callback_data' => 'my_receipts']],
        [['text' => 'Мои петкоины', 'callback_data' => 'my_petcoins']],
        [['text' => 'Обратиться в техническую поддержку', 'callback_data' => 'feedback_welcome']],
    ];
    private $frontendUrl;
    private array $templates;

    public function __construct(Telegram $telegram)
    {
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $this->templates = [
            'docsLinkRules' => Url::to(['/docs/auchan-rules.pdf'], 'https'),
            'auchanKuperUrl' => 'https://kuper.ru/auchan',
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