<?php

namespace app\components\telegram\messages;

use app\components\telegram\Command;
use app\components\telegram\UtilsTrait;
use app\modules\bots\models\bot\Telegram;
use app\modules\params\models\Param;
use Longman\TelegramBot\Entities\ServerResponse;

class MaxReceiptsPerDay extends Command
{
    use UtilsTrait;
    const TYPE = 'max_receipts_per_day';
    protected string $text = 'Можно зарегистрировать не более {{maxReceiptPerDay}} ({{maxReceiptPerDayStr}}) чеков за сутки.';
    protected array $buttons = [
        [['text' => 'Вернуться в меню', 'callback_data' => 'agree_rules_welcome']],
    ];
    private array $templates;

    public function __construct(Telegram $telegram)
    {
        $maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY]);
        $this->templates = [
            'maxReceiptPerDay' => !empty($maxReceiptPerDay) ? $maxReceiptPerDay->value : '',
            'maxReceiptPerDayStr' => !empty($maxReceiptPerDay) ? \Yii::$app->i18n->format("{count, spellout,%spellout-cardinal-neuter-genitive}", ['count' => $maxReceiptPerDay->value], 'ru_RU') : ''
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
        $this->text = $body['text'];
        $telegramResponse = $this->sendMessage();
        $this->telegram->saveRequest(self::TYPE, $body, $telegramResponse);

        return $telegramResponse;
    }
}