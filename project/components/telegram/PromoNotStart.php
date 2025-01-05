<?php

namespace app\components\telegram;

use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class PromoNotStart extends Command
{
    const TYPE = 'promo_not_start';
    protected string $text = 'Добрый день! 
Добро пожаловать в наш чат-бот. 
Акция ещё не началась.   
Дата начала акции: {{promoStartDate}} года.';
    protected array $buttons = [];
    private array $months = [
        'January' => 'января',
        'February' => 'февраля',
        'March' => 'марта',
        'April' => 'апреля',
        'May' => 'мая',
        'June' => 'июня',
        'July' => 'июля',
        'August' => 'августа',
        'September' => 'сентября',
        'October' => 'октября',
        'November' => 'ноября',
        'December' => 'декабря',
    ]; //TODO: заменить на IntlDateFormatter, пересобрать контейнер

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
        $paramPromoStartDateTime = Param::findOne(['param' => 'promoStartDateTime']);
        $promo = str_replace('{{promoStartDate}}', date('j F Y', strtotime($paramPromoStartDateTime->value)), $this->text);
        foreach ($this->months as $eng => $month) {
            $promo = str_replace($eng, $month, $promo);
        }
        $this->text = $promo;
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}