<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use Longman\TelegramBot\Entities\ServerResponse;

class AgreeOtherWelcome extends Command
{
    const TYPE = 'agree_other_welcome';

    protected string $text = 'Добрый день!
Приветствуем в акции «Delicados: Магнит для вечеринки!». 
До получения приза остался всего один шаг!   

Регистрируйте покупки чипсов Delicados и получайте гарантированный Digital подарок (лучшие игры для вечеринки: 
правила игр + карточки для распечатки). Участвуйте в еженедельных розыгрышах сертификатов Магнит и М.Видео.
   
Загружайте сюда чеки и воспользуйтесь шансом получить Главный приз — 500 000 рублей на вечеринку!';
    protected array $buttons = [];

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