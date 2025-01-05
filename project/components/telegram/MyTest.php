<?php

namespace app\components\telegram;

use Longman\TelegramBot\Entities\ServerResponse;

class MyTest extends Command
{
    use UtilsTrait;
    const TYPE = 'my_test';
    protected string $text = 'Выберите тест';
    protected array $buttons = [
        [['text' => 'Тест для владельцев кошек', 'callback_data' => 'cat_test1']],
        [['text' => 'Тест для владельцев собак', 'callback_data' => 'dog_test1']],
        [['text' => 'Тест для владельцев кошек и собак', 'callback_data' => 'catdog_test1']],
    ];
    private $alterText = "Тест пройден.\n\nНа вашем счету {{petcoinsCount}} петкоинов.\nЗарабатывайте еще больше петкоинов, увеличивыйте шансы на победу, регистрируя чеки!";
    private $alterButtons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
        [['text' => 'Ошибка в количестве Петкоинов', 'callback_data' => 'feedback_welcome']],
        [['text' => 'Зарегистрировать ещё один чек', 'web_app' => ['url' => '{{miniAppUrl}}']]],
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
        if($this->telegram->profile->is_test_passed) {
            $this->templates['petcoinsCount'] = $this->telegram->profile->petcoin_count;
            $body = $this->contentProcessing(['text' => $this->alterText, 'buttons' => $this->alterButtons]);
            $this->text = $body['text'];
            $this->buttons = $body['buttons'];
            return $this->sendMessage();
        }
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}