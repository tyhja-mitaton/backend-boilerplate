<?php

namespace app\modules\bots\models\bot;

use app\components\graylog\GrayLogger;
use app\modules\bots\models\BotTelegram;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Exception\TelegramException;
use Longman\TelegramBot\Request;
use Yii;
use yii\db\Exception;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * @property-read int $lastType
 * @property string $apiKey
 * @property Profile $profile
 */
class Telegram extends BotTelegram
{
    public ?Profile $profile = null;
    public string $apiKey;
    public bool $working;
    public \Longman\TelegramBot\Telegram $telegram;

    /** @var string */
    private $frontendUrl;

    /** @var string */
    public $miniAppUrl;

    /** @var string */
    public $receiptMiniAppUrl;


    /**
     * @throws TelegramException
     */
    public function init(): void
    {
        parent::init();
        $telegramApiKey = Param::findOne(['param' => 'telegramApiKey']);
        if ($telegramApiKey && $telegramApiKey->value) {
            $this->apiKey = $telegramApiKey->value;
            $this->working = true;
            $this->telegram = new \Longman\TelegramBot\Telegram($this->apiKey);
            Request::initialize($this->telegram);
        } else {
            $this->working = false;
        }
        $this->frontendUrl = Param::findOne(['param' => 'frontendUrl']);
        $baseApi = Param::findOne(['param' => Param::PARAM_API_URL])->value ?? '';
        $paramsMiniAppUrl = [
            'baseApi' => $baseApi,
            'endpointWidget' => Param::findOne(['param' => Param::PARAM_ADD_RECEIPT_TELEGRAM_ENDPOINT])->value ?? '',
            'i18nSuccessTitle' => Param::findOne(['param' => Param::PARAM_ADD_RECEIPT_TELEGRAM_SUCCESS_TITLE])->value ?? '',
            'i18nSuccessSubTitle' => Param::findOne(['param' => Param::PARAM_ADD_RECEIPT_TELEGRAM_SUCCESS_SUBTITLE])->value ?? '',
        ];
        $this->miniAppUrl = 'https://webapp-receipt-widget.mnbvcx.ru?' . http_build_query($paramsMiniAppUrl);

        $paramsReceiptMiniAppUrl = [
            'baseApi' => $baseApi,
            'prizes' => Param::findOne(['param' => Param::PARAM_GET_PRIZES_TELEGRAM_ENDPOINT])->value ?? '',
            'checks' => Param::findOne(['param' => Param::PARAM_GET_RECEIPTS_TELEGRAM_ENDPOINT])->value ?? '',
        ];
        $this->receiptMiniAppUrl = 'https://orbit-vebapp-chekov-i-prizov.mnbvcx.ru?' . http_build_query($paramsReceiptMiniAppUrl);
    }

    public function getLastType()
    {
        $message = self::find()->andWhere('`type` IS NOT NULL')->andWhere([
            'profile_id' => $this->profile->id,
        ])->orderBy('`id` DESC')->offset(1)->limit(1)->one();

        if (!$message) {
            return -1;
        }

        return $message->type;
    }

    public const URL = '';

    public function request($function, $data): ServerResponse|bool
    {
        if (!$this->working) {
            return false;
        }
        /* @var $response ServerResponse */
        $response = Request::$function($data);
        if ($response->getErrorCode()) {
            //(new DeveloperTG())->sendMessage();
            Yii::error(['TelegramRequest:' . $function . "\n" . Json::encode($data) . "\n" . Json::encode($response->getRawData())]);
        }
        $grayLoggerParams = ['function' => $function, 'data' => $data, 'response' => $response->getRawData()];
        if ($this->profile) {
            $grayLoggerParams['profile'] = $this->profile->id;
        }
        GrayLogger::api('Bot request in telegram', '', $grayLoggerParams, 'BotTelegramRequest');
        return $response;
    }

    /**
     * @param string $type
     * @param array $body
     * @param bool|ServerResponse $telegramResponse
     * @return void
     * @throws Exception
     */
    public function saveRequest(string $type, array $body, bool|ServerResponse $telegramResponse): void
    {
        $model = new self();
        $model->profile_id = $this->profile->id;
        $model->type = $type;
        $model->content = $body['text'];
        $model->chat_id = $this->profile->telegram_id;
        $model->buttons = isset($body['buttons']) ? Json::encode($body['buttons']) : null;
        if ($type === 'main_menu' && is_object($telegramResponse)) {
            $model->content = serialize($telegramResponse);
        }
        $model->message_id = $telegramResponse && $telegramResponse->isOk() ? $telegramResponse->getResult()->message_id : null;
        $model->inline_reset = isset($body['buttons']) && count($body['buttons']) > 0 ? 'no' : 'yes';
        $model->save(false);
    }
}
