<?php

namespace app\modules\bots\models\bot;

use app\components\graylog\GrayLogger;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\bots\models\BotTelegram;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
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
    private $templates = [];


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
        $this->miniAppUrl = Url::to(['/bots/telegram/mini-app'], 'https');

        $maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY]);
        $this->templates = [
            'docsLinkRules' => Url::to(['/docs/rules_magnit.pdf'], 'https'),
            'docsLinkUserAgreement' => Url::to(['/docs/user-agreement_magnit.pdf'], 'https'),
            'maxReceiptPerDay' => !empty($maxReceiptPerDay) ? $maxReceiptPerDay->value : '',
            'maxReceiptPerDayStr' => !empty($maxReceiptPerDay) ? \Yii::$app->i18n->format("{count, spellout,%spellout-cardinal-neuter-genitive}", ['count' => $maxReceiptPerDay->value], 'ru_RU') : ''
        ];

    }

    public static array $types = [
        'receipt_date_welcome' => [
            'text' => 'Введите дату покупки в формате дд.мм.гггг
(например: 10.08.2021)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_date_bad' => [
            'text' => 'К сожалению, дата была введена в неправильном формате.
Перепроверьте и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_time_welcome' => [
            'text' => 'Введите время покупки в формате --:-- (например: 15:45)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_time_bad' => [
            'text' => 'К сожалению, время была введена в неправильном формате.
Перепроверьте и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fd_welcome' => [
            'text' => 'Введите ФД (1-10 цифр в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fd_bad' => [
            'text' => 'К сожалению, не удалось распознать номер чека. Пожалуйста, проверьте формат (1-10 цифр), правильность написания и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fn_welcome' => [
            'text' => 'Введите ФН (16 цифр в начале или в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fn_bad' => [
            'text' => 'К сожалению, не удалось распознать номер фискального накопителя. Пожалуйста, проверьте формат (16 цифр), правильность написания ФН и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fp_welcome' => [
            'text' => 'Введите ФП или ФПД (8-10 цифр в конце чека)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_fp_bad' => [
            'text' => 'К сожалению, не удалось распознать номер фискального признака. Пожалуйста, проверьте формат (8-10), правильность написания ФП и введите ещё раз или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_sum_welcome' => [
            'text' => 'Введите сумму чека цифрами с копейками в формате __.__ (например 1568.00)',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'receipt_sum_bad' => [
            'text' => 'Извините, формат суммы чека неверен. Перепроверьте (пример: 568.00) или нажмите кнопку, если хотите вернуться к меню.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'not_found' => [
            'text' => 'Кажется мне пора сделать паузу — не могу разобрать этот набор символов.   
Пожалуйста, воспользуйтесь кнопками для навигации внизу.',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
        'feedback_answer' => [
            'text' => 'Ответ',
            'buttons' => [
                [['text' => 'Вернуться в меню', 'callback_data' => 'main_menu']],
            ],
        ],
    ];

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

    public function getBodyMessageByType(string $type, string $text = '', $exBody = [])
    {
        if (!isset(self::$types[$type])) {
            return self::$types['not_found'];
        }
        $body = self::$types[$type];
        if (!empty($exBody)) {
            foreach (['text', 'buttons'] as $key) {
                if (ArrayHelper::keyExists($key, $exBody)) {
                    $body[$key] = $exBody[$key];
                }
            }
        }
        if (!empty($text)) {
            $body['text'] = $text;
        }
        /*if ($type === 'faq_welcome') {
            $i = 1;
            foreach (self::$questions as $question) {
                $body['buttons'][] = [['text' => $question[0], 'callback_data' => 'faq_question' . $i]];
                $i++;
            }
        }*/
        return $this->contentProcessing($body);
    }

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

    /**
     * @param array $body
     * @return array
     * @throws \Exception
     */
    private function contentProcessing(array $body): array
    {
        if (isset($body['text'])) {
            $body['text'] = $this->replaceTemplate($body['text']);
        }

        if (isset($body['buttons'])) {
            foreach ($body['buttons'] as $key1 => $item1) {
                foreach ($item1 as $key2 => $item2) {
                    if (!is_array($item2)) {
                        $body['buttons'][$key1][$key2] = $this->replaceTemplate($item2);
                    } else {
                        foreach ($item2 as $key3 => $value) {
                            if (!is_array($value)) {
                                if (($replace = $this->replaceTemplate($value)) !== false) {
                                    $body['buttons'][$key1][$key2][$key3] = $replace;
                                } else {
                                    unset($body['buttons'][$key1][$key2]);
                                }
                            } else {
                                foreach ($value as $key4 => $value2) {
                                    if (!is_array($value2)) {
                                        if (($replace = $this->replaceTemplate($value2)) !== false) {
                                            $body['buttons'][$key1][$key2][$key3][$key4] = $replace;
                                        } else {
                                            unset($body['buttons'][$key1][$key2]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $body;
    }

    /**
     * @param string $text
     * @return false|string
     * @throws \Exception
     */
    private function replaceTemplate(string $text): false|string
    {
        if (stripos($text, '{{frontendUrl}}') !== false) {
            if (!empty($this->profile) && !empty($this->frontendUrl)) {
                $urlResult = filter_var($this->profile->email, FILTER_VALIDATE_EMAIL) && $this->profile->email_confirm === 'yes' ? 1 : 0;
                $fullFrontUrl = $this->frontendUrl?->value . '?result=' . $urlResult . '&auth_key=' . $this->profile->authKeyForFront();
                $text = str_replace('{{frontendUrl}}', $fullFrontUrl, $text);
            } else {
                return false;
            }
        }

        if (stripos($text, '{{miniAppUrl}}') !== false) {
            if (!empty($this->profile) && !empty($this->miniAppUrl)) {
                $miniAppUrl = $this->miniAppUrl . '?id=' . $this->profile->id;
                $text = str_replace('{{miniAppUrl}}', $miniAppUrl, $text);
            } else {
                return false;
            }
        }

        foreach ($this->templates as $template => $value) {
            if (stripos($text, '{{'. $template .'}}') !== false) {
                if (empty($value)) {
                    return false;
                }
                $text = str_replace('{{'. $template .'}}', $value, $text);
            }

        }

        return is_array($text) ? current($text) : $text;
    }
}
