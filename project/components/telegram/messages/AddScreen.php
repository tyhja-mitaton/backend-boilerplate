<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Entities\ServerResponse;

class AddScreen extends Command
{
    const TYPE = 'add_screen';
    protected string $text = 'Для того чтобы стать претендентом на получение Специального Приза: Дизайнерская миска, осталось совсем немного: просто  вступите в «Зооклуб» в мобильном приложении «Мой Ашан» и загрузите скрин из приложения.

Для вступления в «Зооклуб»  необходимо в мобильном приложении в разделе «Мой Ашан» перейти в раздел «Зооклуб» и нажать кнопку «Вступить в клуб». 
Уверены, у вас все получится!';
    protected array $buttons = [
        [['text' => 'Загрузить скрин', 'callback_data' => 'add_screen_upload']],
        [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
    ];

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

        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}