<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use Longman\TelegramBot\Entities\ServerResponse;

class ReceiptFinish extends Command
{
    use UtilsTrait;
    const TYPE = 'receipt_finish';
    protected string $text = 'Отлично, ваш чек уже отправлен на модерацию! ✅
Скоро мы его проверим. В некоторых случаях процесс может занять до 72 часов, но обычно все происходит намного быстрее 😊
Вы можете загрузить еще один чек — так шансы на выигрыш вырастут! 💫
Чтобы узнать статус своего чека, вернитесь в главное меню.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Загрузить ещё один чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
    ];
    private array $templates = [];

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