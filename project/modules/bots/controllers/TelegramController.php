<?php

namespace app\modules\bots\controllers;

use app\components\DeveloperTG;
use app\components\graylog\GrayLogger;
use app\components\helpers\MyHelper;
use app\components\MainApiController;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\bots\models\bot\Telegram;
use app\modules\bots\models\BotTelegram;
use app\modules\feedbacks\models\Feedback;
use app\modules\game\models\Game;
use app\modules\logs\models\Log;
use app\modules\mails\models\Mail;
use app\modules\params\models\Param;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileCreate;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptHistory;
use app\modules\receipts\models\ReceiptProduct;
use Longman\TelegramBot\Exception\TelegramException;
use Throwable;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\Exception;
use yii\filters\AccessControl;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\Response;

/**
 * CRUD actions for Bot model.
 */
class TelegramController extends MainApiController
{
    public $logExceptActions = ['index', 'mini-app', 'mini-app-request'];
    public DeveloperTG $devTg;

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $this->devTg = new DeveloperTG();
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['optional'] = ['index', 'mini-app', 'mini-app-request'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['index', 'mini-app', 'mini-app-request'],
                        'roles' => ['?', '@'],
                    ],
                ])
            ],
        ]);
    }

    /**
     * @throws TelegramException
     * @throws InvalidConfigException
     * @throws Exception|Throwable
     */
    public function actionIndex()
    {
        $data = Yii::$app->request->getBodyParams();
        $telegram = new Telegram();
        if(!$telegram->working){
            $this->devTg->sendMessage('Приходит коллбек бота хотя в параметрах ключ не указан');
            return true;
        }
        $messagePhoto = false;
        $photoSize = false;
        $messageDocument = false;
        $callback_query_text = false;
        if (ArrayHelper::keyExists('message', $data)) {
            $messageText = ArrayHelper::keyExists('text', $data['message']) ? $data['message']['text'] : '';
            $messageChatId = ArrayHelper::keyExists('chat', $data['message']) ? $data['message']['chat']['id'] : null;
            $messageId = ArrayHelper::keyExists('message_id', $data['message']) ? $data['message']['message_id'] : null;
            if (ArrayHelper::keyExists('message', $data) && ArrayHelper::keyExists('photo', $data['message'])) {
                $width = 0;
                foreach ($data['message']['photo'] as $s) {
                    if ($s['width'] > $width) {
                        $width = $s['width'];
                        $messagePhoto = $s['file_id'];
                        $photoSize = $s['file_size'];
                    }
                }
            }
            $messageDocument = ArrayHelper::keyExists('document', $data['message']) ? $data['message']['document']['file_id'] : false;
            $first_name = ArrayHelper::getValue($data, 'message.chat.first_name');
            $username = ArrayHelper::getValue($data, 'message.chat.username');
        } elseif (ArrayHelper::keyExists('callback_query', $data)) {
            $messageText = ArrayHelper::getValue($data, 'callback_query.data', '');
            $messageChatId = $data['callback_query']['from']['id'];
            $messageId = ArrayHelper::getValue($data, 'callback_query.message.message_id');
            $first_name = $data['callback_query']['from']['first_name'];
            $username = ArrayHelper::getValue($data, 'callback_query.from.username');
            $callback_query_text = true;
        } elseif (ArrayHelper::keyExists('my_chat_member', $data)) {
            return true;
        } else {
            $this->devTg->sendMessage('Тип не найден:' . Json::encode($data));
        }

        //очищаем кнопки если вебхук от кнопок
        if (ArrayHelper::keyExists('callback_query', $data) && $data['callback_query'] && !$messageDocument && !$messagePhoto) {
            $messageId = $data['callback_query']['message']['message_id'];
            BotTelegram::updateAll(['inline_reset' => 'yes'], ['chat_id' => $messageChatId, 'message_id' => $messageId]);
            $telegram->request('editMessageReplyMarkup', [
                'chat_id' => $messageChatId,
                'message_id' => $messageId,
                "reply_markup" => Json::encode([
                    'inline_keyboard' => []
                ]),
            ]);
        }
        $paramPromoStartDateTime = Param::findOne(['param' => 'promoStartDateTime']);
        if ($paramPromoStartDateTime && time() < strtotime($paramPromoStartDateTime->value)) {
            $telegram->request('sendMessage', [
                'chat_id' => $messageChatId,
                'text' => Telegram::$types['promo_not_start']['text'],
            ]);
            return true;
        }
        $paramPromoFinishDateTime = Param::findOne(['param' => 'promoFinishDateTime']);
        if ($paramPromoFinishDateTime && time() > strtotime($paramPromoFinishDateTime->value)) {
            $telegram->request('sendMessage', [
                'chat_id' => $messageChatId,
                'text' => Telegram::$types['promo_finish']['text'],
            ]);
            return true;
        }

        $profile = Profile::findOne(['telegram_id' => $messageChatId]);
        $botMessageIN = new BotTelegram();
        $botMessageIN->profile_id = $profile?->id;
        $botMessageIN->content = $messageText;
        $botMessageIN->chat_id = $messageChatId;
        $botMessageIN->message_id = $messageId;
        $botMessageIN->type = 'in_text';
        $botMessageIN->channel = 'in';
        $botMessageIN->first_name = $first_name;
        $botMessageIN->username = $username;
        $botMessageIN->save();

        $promocode = substr($messageText, 7);

        if (strlen($promocode) !== 8) {
            $promocode = '11111111';
        }
        //если
        $profileByPromocode = Profile::findOne([
            'promocode' => $promocode,
        ]);

        if ($profile && $profileByPromocode && !$profileByPromocode->telegram_id) {
            BotTelegram::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Receipt::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Feedback::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Log::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Mail::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Game::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            Prize::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            ReceiptHistory::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);
            ReceiptProduct::updateAll(['profile_id' => $profileByPromocode->id], ['profile_id' => $profile->id]);

            $profile->delete();
            $profileByPromocode->updateAttributes([
                'telegram_id' => $messageChatId,
            ]);
            $profile = $profileByPromocode;
            $telegram->profile = $profile;
            return $telegram->sendMessage('success_connect');
        } else {
            $profile = Profile::findOne([
                'telegram_id' => $messageChatId,
            ]);
            if (!$profile) {
                $promocode = substr($messageText, 7);
                if (strlen($promocode) !== 8) {
                    $promocode = '11111111';
                }

                $profile = Profile::findOne([
                    'promocode' => $promocode,
                ]);

                $profile?->updateAttributes([
                    'telegram_id' => $messageChatId,
                ]);

                if (!$profile) {
                    $model = new ProfileCreate();
                    $model->reg_bot = 'yes';
                    $model->email = $messageChatId . '@tg.bot';
                    $model->telegram_id = $messageChatId;
                    $model->save(false);
                    $profile = Profile::findOne([
                        'telegram_id' => $messageChatId,
                    ]);
                }
            }
        }
        Yii::$app->user->identity = $profile;
        $telegram->profile = $profile;
        //удаляем лишные кнопки с сообщений
        $messagesResets = BotTelegram::find()->where([
            'profile_id' => $profile->id,
            'inline_reset' => 'no'
        ])->andWhere('message_id IS NOT NULL AND buttons IS NOT NULL')->all();
        foreach ($messagesResets as $messageReset) {
            $messageReset->updateAttributes(['inline_reset' => 'yes']);
            $telegram->request('editMessageReplyMarkup', [
                'chat_id' => $messageReset->chat_id,
                'message_id' => $messageReset->message_id,
                "reply_markup" => Json::encode([
                    'inline_keyboard' => []
                ]),
            ]);
        }
        $botMessageIN->updateAttributes([
            'profile_id' => $profile->id
        ]);
        $lastType = $telegram->getLastType();
        $newReceipt = true;
        if (!in_array($lastType, ['receipt_photo_welcome', 'receipt_photo_bad']) && ($messagePhoto || $messageDocument)) {
            $lastType = 'receipt_photo_welcome';
            $newReceipt = false;
        }
        if ($messageText === 'agree_rules_welcome') {
            return $telegram->sendMessage('agree_rules_welcome');
        }

        if (($lastType === 'agree_other_welcome' || $lastType === 'agree_rules_welcome') && $messageText === 'agreement') {
            if ($profile->agree_other !== 'yes' || $profile->agree_rules !== 'yes') {
                $profile->updateAttributes(['agree_rules' => 'yes', 'agree_other' => 'yes']);
            }
            return $telegram->sendMessage('main_menu');
        }

        if (ArrayHelper::isIn($messageText, ['main_menu', '/start'])) {
            if (!$profile->isAgreeOtherAndRulesYes()) {
                return $telegram->sendMessage('agree_other_welcome');
            } else {
                return $telegram->sendMessage('main_menu');
            }
        }

        if ($messageText === 'my_receipts' || $messageText === '/s' || $messageText === '/status') {
            return $telegram->sendReceiptsMessage();
        }

        if ($messageText === 'reject_receipts') {
            return $telegram->sendRejectReceiptsMessage();
        }

        if ($messageText === 'my_prizes') {
            return $telegram->sendPrizesMessage();
        }

        if ($messageText === 'receipt_requirement') {
            return $telegram->sendMessage('receipt_requirement');
        }

        if ($messageText === 'faq_welcome') {
            return $telegram->sendMessage('faq_welcome');
        }
        if ($messageText === 'req_receipt') {
            return $telegram->sendMessage('req_receipt');
        }
        if ($messageText === 'feedback_welcome') {
            return $telegram->sendMessage('feedback_welcome');
        }
        if ($messageText === 'agree_rules_welcome') {
            return $telegram->sendMessage('agree_rules_welcome');
        }
        if ($messageText === 'register_receipt_photo') {
            return $telegram->sendMessage('receipt_photo_welcome');
        }

        $i = 1;
        foreach (Telegram::$questions as $question) {
            if ($messageText === 'faq_question' . $i) {
                return $telegram->sendMessage('faq_question', $question[1]);
            }
            $i++;
        }

        if (!$callback_query_text && $lastType === 'feedback_welcome') {
            $model = new Feedback();
            $model->profile_id = $profile->id;
            $model->name = $profile->first_name;
            $model->email = $profile->email;
            $model->text = $messageText;
            $model->save(false);
            return $telegram->sendMessage('feedback_finish');
        }

        if ($lastType === 'receipt_photo_welcome' || $lastType === 'receipt_photo_bad') {
            if ($messagePhoto || $messageDocument) {
                $fileId = $messagePhoto ?: $messageDocument;
                $result = $telegram->request('getFile', ['file_id' => $fileId])->getResult();
                $result = Json::decode($result);
                if ($result && is_array($result) && strlen($result['file_path']) > 1) {
                    $tg_file = 'https://api.telegram.org/file/bot' . $telegram->apiKey . '/' . $result['file_path'];
                    $infoExtention = pathinfo($tg_file, PATHINFO_EXTENSION);
                    $filename = substr(md5(microtime()), 0, 28) . '.' . $infoExtention;
                    if (ArrayHelper::isIn($infoExtention, ['jpg', 'jpeg', 'png', 'gif']) && !empty($photoSize) && $photoSize <= 10 * 1024 * 1024) {
                        $filePath = Yii::getAlias('@app') . '/html/uploads/receipt/' . $filename;
                        if (!$profile->isAgreeOtherAndRulesYes()) {
                            $telegram->sendMessage('agree_other_welcome');
                            return true;
                        }
                        if (!$newReceipt && $this->isMaxReceiptPerDay($profile)) {
                            $telegram->sendMessage('max_receipts_per_day');
                            return true;
                        }
                        @copy($tg_file, $filePath);
                        /*Отправить в АПМ*/
                        if (file_exists($filePath)) {
                            chmod($filePath, 0777);
                            $qrFile = null;
                            try {
                                $qrInfo = MyHelper::BarcodeProcess(Url::home(true) . 'uploads/receipt/' . $filename);
                                if (strlen($qrInfo) > 60) {
                                    $qrFile = str_replace('&amp;', '&', $qrInfo);
                                }
                            } catch (\Throwable $e) {
                                Yii::$app->errorHandler->logException($e);
                            }
                            $saveReceipt = $this->saveReceipt($qrFile, $profile, Receipt::SOURCE_MANUAL, $newReceipt, $filename);
                            $this->devTg->sendMessage($saveReceipt->status);
                            if (!in_array($saveReceipt->status, [Receipt::STATUS_APPROVED, Receipt::STATUS_REJECTED])) {
                                return $telegram->sendMessage('receipt_finish');
                            }
                            return true;
                        } else {
                            return $telegram->sendMessage('receipt_photo_bad');
                        }
                    } else {
                        return $telegram->sendMessage('receipt_photo_bad');
                    }
                }
            }
            return $telegram->sendMessage('receipt_photo_bad');
        }

        if ($lastType === 'receipt_fn_welcome' || $lastType === 'receipt_fn_bad') {
            if (!preg_match("/^[0-9]{16}$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_fn_bad');
            } else {
                $profile->updateAttributes([
                    'receipt_fn' => $messageText,
                ]);
                return $telegram->sendMessage('receipt_fd_welcome');
            }
        }

        if ($lastType === 'receipt_fd_welcome' || $lastType === 'receipt_fd_bad') {
            if (!preg_match("/^[0-9]{1,10}$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_fd_bad');
            } else {
                $profile->updateAttributes([
                    'receipt_fd' => $messageText,
                ]);
                return $telegram->sendMessage('receipt_fp_welcome');
            }
        }

        if ($lastType === 'receipt_fp_welcome' || $lastType === 'receipt_fp_bad') {
            if (!preg_match("/^[0-9]{8,10}$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_fp_bad');
            } else {
                $profile->updateAttributes([
                    'receipt_fp' => $messageText,
                ]);
                return $telegram->sendMessage('receipt_date_welcome');
            }
        }

        if ($lastType === 'receipt_date_welcome' || $lastType === 'receipt_date_bad') {
            if (!preg_match("/(0[1-9]|[12][0-9]|3[01])[\.](0[1-9]|1[012])[\.](19|20)\d\d$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_date_bad');
            } else {
                $profile->updateAttributes([
                    'receipt_date' => $messageText,
                ]);
                return $telegram->sendMessage('receipt_time_welcome');
            }
        }

        if ($lastType === 'receipt_time_welcome' || $lastType === 'receipt_time_bad') {
            if (!preg_match("/^(0[0-9]|1[0-9]|2[0-3])[\:](0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9])$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_time_bad');
            } else {
                $profile->updateAttributes([
                    'receipt_time' => $messageText,
                ]);
                return $telegram->sendMessage('receipt_sum_welcome');
            }
        }

        if ($lastType === 'receipt_sum_welcome' || $lastType === 'receipt_sum_bad') {
            if (!preg_match("/^[0-9]{1,10}[\.][0-9]{2}$/", $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                return $telegram->sendMessage('receipt_sum_bad');
            }
            $profile->updateAttributes([
                'receipt_sum' => $messageText,
            ]);
            $qr = 't=' . date('Ymd', strtotime($profile->receipt_date)) . 'T' . MyHelper::onlyNumber($profile->receipt_time) . '&s=' . $profile->receipt_sum . '&fn=' . $profile->receipt_fn . '&i=' . $profile->receipt_fd . '&fp=' . $profile->receipt_fp . '&n=1';
            $this->saveReceipt($qr, $profile);
            $profile->updateAttributes([
                'receipt_fn' => NULL,
                'receipt_fd' => NULL,
                'receipt_fp' => NULL,
                'receipt_date' => NULL,
                'receipt_time' => NULL,
                'receipt_sum' => NULL,
            ]);
            return $telegram->sendMessage('receipt_finish');
        }

        return $telegram->sendMessage('not_found');
    }

    /**
     * @throws Exception
     */
    public function actionMiniAppRequest()
    {
        $paramPromoFinishDateTime = Param::findOne(['param' => 'promoFinishDateTime']);
        if ($paramPromoFinishDateTime && time() > strtotime($paramPromoFinishDateTime->value)) {
            return false;
        }
        $posts = Yii::$app->request->post();
        $profile = Profile::findOne($posts['id']);

        if ($profile) {
            $telegram = new Telegram();
            $telegram->profile = $profile;
            //удаляем лишные кнопки с сообщений
            $messagesResets = BotTelegram::find()->where([
                'profile_id' => $profile->id,
                'inline_reset' => 'no'
            ])->andWhere('message_id IS NOT NULL AND buttons IS NOT NULL')->all();
            foreach ($messagesResets as $messageReset) {
                $messageReset->updateAttributes(['inline_reset' => 'yes']);
                $telegram->request('editMessageReplyMarkup', [
                    'chat_id' => $messageReset->chat_id,
                    'message_id' => $messageReset->message_id,
                    "reply_markup" => Json::encode([
                        'inline_keyboard' => []
                    ]),
                ]);
            }
            if ($this->isMaxReceiptPerDay($profile)) {
                $telegram->sendMessage('max_receipts_per_day');
                return true;
            }

            if ($posts['data'] === 'image') {
                $telegram->sendMessage('receipt_photo_welcome');
            } elseif ($posts['data'] === 'manual') {
                $telegram->sendMessage('receipt_fn_welcome');
            } elseif (strlen($posts['data']) > 60 && strlen($posts['data']) < 80) {
                $qr = $posts['data'];
                $receipt = $this->saveReceipt($qr, $profile, Receipt::SOURCE_MANUAL);
                if (!in_array($receipt->status, [Receipt::STATUS_APPROVED, Receipt::STATUS_REJECTED])) {
                    $telegram->sendMessage('receipt_finish');
                }
            } else {
                $telegram->sendMessage('not_found');
            }

            return true;
        }

        return false;
    }

    public function actionMiniApp(): string
    {
        $this->layout = 'main-empty';
        Yii::$app->response->format = Response::FORMAT_HTML;
        return $this->render('mini-app');
    }

    /**
     * @param Profile $profile
     * @return bool
     */
    private function isMaxReceiptPerDay(Profile $profile): bool
    {
        if (($maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY])) && !empty($maxReceiptPerDay->value)) {
            $countReceipts = Receipt::find()
                ->andWhere(['profile_id' => $profile->id])
                ->andWhere(['!=', 'status', Receipt::STATUS_REJECTED])
                ->andWhere('created_at BETWEEN :date AND :date2', [
                    ':date' => date('Y-m-d') . ' 00:00:00',
                    ':date2' => date('Y-m-d') . ' 23:59:59',
                ])->count();

            return $countReceipts >= $maxReceiptPerDay->value;
        }
        return false;
    }

    /**
     * @throws Exception
     */
    private function saveReceipt(string|null $qr, Profile $profile, string $source = Receipt::SOURCE_SCAN, $newReceipt = true, $image = null): Receipt
    {
        $lastFingerprint = null;
        if ($profile->fingerprint) {
            $fingerprints = explode(',', $profile->fingerprint);
            $lastFingerprint = end($fingerprints);
        }
        if ($newReceipt) {
            $receipt = new Receipt();
            $receipt->profile_id = $profile->id;
            $receipt->source = $source;
            $receipt->hash = $lastFingerprint;
            $receipt->ip = Yii::$app->request->userIP;
        } else {
            $receipt = Receipt::find()->where(['profile_id' => $profile->id])->orderBy('id DESC')->one();
            if (!$receipt) {
                $receipt = new Receipt();
                $receipt->profile_id = $profile->id;
                $receipt->source = $source;
                $receipt->hash = $lastFingerprint;
                $receipt->ip = Yii::$app->request->userIP;
            }
        }
        if ($image) {
            $images = [$image];
            if (!empty($receipt->photos)) {
                $photos = Json::decode($receipt->photos);
                if ($photos) {
                    $images = array_merge($photos, $images);
                }
            }
            $receipt->photos = Json::encode($images);
        }
        if ($qr) {
            $parseQR = Receipt::parseQR($qr);
            $receipt->qr = $parseQR['qr'];
            $existReceiptQr = Receipt::find()->andWhere(['qr' => $receipt->qr])->one();
            if ($existReceiptQr && ($receipt->isNewRecord || (!$receipt->isNewRecord && $existReceiptQr->id != $receipt->id))) {
                $receipt->save(false);
                $receipt->changeStatus(Receipt::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                    'dublicate_id' => $existReceiptQr->id,
                ]);
            }
        }
        $receipt->save(false);
        if ($receipt->status == Receipt::STATUS_REJECTED) {
            GrayLogger::action(
                'Registration of checks - The check has already been registered',
                '',
                [
                    'profile' => $profile->id,
                    'receipt' => $receipt->id,
                    'status_check' => $receipt->status,
                    'reject_reason' => $receipt->reject_reason,
                    'telegram_bot' => true
                ],
                'RegistrationChecks'
            );
        } elseif ($receipt->status == Receipt::STATUS_APPROVED) {
            GrayLogger::action(
                'Registration of checks - The check has been successfully registered.',
                '',
                [
                    'profile' => $profile->id,
                    'receipt' => $receipt->id,
                    'status_check' => $receipt->status,
                    'telegram_bot' => true
                ],
                'RegistrationChecks'
            );
        } else {
            GrayLogger::action(
                'Registration of checks - The check has been accepted for processing.',
                '',
                [
                    'profile' => $profile->id,
                    'receipt' => $receipt->id,
                    'status_check' => $receipt->status,
                    'reject_reason' => $receipt->reject_reason,
                    'telegram_bot' => true
                ],
                'RegistrationChecks'
            );
        }
        return $receipt;
    }

}
