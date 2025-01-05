<?php

namespace app\components\telegram;

use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class PromoFinish extends Command
{
    const TYPE = 'promo_finish';
    protected string $text = 'Добрый день! Спасибо, что заглянули, но период совершения покупки для участия в Акции завершился {{promoFinishDate}} года.';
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
        $paramPromoStartDateTime = Param::findOne(['param' => 'promoFinishDateTime']);
        $promo = str_replace('{{promoFinishDate}}', date('j F Y', strtotime($paramPromoStartDateTime->value)), $this->text);
        foreach ($this->months as $eng => $month) {
            $promo = str_replace($eng, $month, $promo);
        }
        $this->text = $promo;
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, ['text' => $this->text, 'buttons' => $this->buttons], $telegramResponse);

        return $telegramResponse;
    }
}