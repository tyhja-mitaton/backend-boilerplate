<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;
use yii\helpers\Url;

class MyPetcoins extends Command
{
    use UtilsTrait;
    const TYPE = 'my_petcoins';
    const IMAGE_PATH = '/images/my_petcoins.png';

    protected string $text = 'На вашем счету {{petcoinCount}} Петкоинов Зарабатывайте еще больше Петкоинов, увеличивыйте шансы на победу, регистрируя чеки!';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Ошибка в количестве Петкоинов', 'callback_data' => 'feedback_welcome']],
        [['text' => 'Зарегистрировать ещё один чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
    ];

    private array $templates = [];

    public function execute(...$params)
    {
        return $this->send($params[0] ?? []);
    }

    private function send($buttons): bool|string|ServerResponse
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }
        $this->templates['petcoinCount'] = $this->telegram->profile->petcoin_count;
        $body = $this->contentProcessing(['text' => $this->text, 'buttons' => $this->buttons]);
        $this->text = $body['text'];
        $this->buttons = [];
        $this->sendSticker(\Yii::$app->params['telegram']['stickerPetcoinsCount']);//Url::to([self::IMAGE_PATH, 't' => time()], 'https')
        $this->buttons = empty($buttons) ? $body['buttons'] : $buttons;
        $telegramResponse = $this->sendMessage();
        if(empty($buttons)) {
            $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);
        }

        return $telegramResponse;
    }
}