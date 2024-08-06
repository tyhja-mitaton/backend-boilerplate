<?php

namespace app\modules\bots\controllers;

use app\components\DeveloperTG;
use app\components\helpers\MyHelper;
use app\components\MainApiController;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\bots\models\bot\Telegram;
use app\modules\bots\models\BotTelegram;
use app\modules\feedbacks\models\Feedback;
use app\modules\params\models\Param;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileCreate;
use app\modules\receipts\models\Receipt;
use Longman\TelegramBot\Exception\TelegramException;
use Throwable;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\Exception;
use yii\filters\AccessControl;
use yii\helpers\Json;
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
        //$this->devTg->sendMessage(Json::encode($data));
        $messagePhoto = false;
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
                    }
                }
            }
            $messageDocument = ArrayHelper::keyExists('document', $data['message']) ? $data['message']['document']['file_id'] : false;
            $first_name = $data['message']['chat']['first_name'];
            $username = $data['message']['chat']['username'];
        } elseif (ArrayHelper::keyExists('callback_query', $data)) {
            $messageText = $data['callback_query']['data'];
            $messageChatId = $data['callback_query']['from']['id'];
            $messageId = $data['callback_query']['message']['message_id'];
            $first_name = $data['callback_query']['from']['first_name'];
            $username = $data['callback_query']['from']['username'];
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
            $messages2 = BotTelegram::find()->andWhere(['user_id' => $profile->id])->all();

            foreach ($messages2 as $message2) {
                $message2->updateAttributes([
                    'profile_id' => $profileByPromocode->id,
                ]);
            }

            $receipts2 = Receipt::find()->andWhere(['profile_id' => $profile->id])->all();

            foreach ($receipts2 as $receipt2) {
                $receipt2->updateAttributes([
                    'profile_id' => $profileByPromocode->id,
                ]);
            }

            $feedbacks2 = Feedback::find()->andWhere(['profile_id' => $profile->id])->all();

            foreach ($feedbacks2 as $feedback2) {
                $feedback2->updateAttributes([
                    'profile_id' => $profileByPromocode->id,
                ]);
            }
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

        if ($lastType === 'agree_other_welcome' && $messageText === 'yes') {
            $profile->updateAttributes(['agree_other' => 'yes']);
            return $telegram->sendMessage('agree_pd_welcome');
        }

        if ($lastType === 'agree_other_welcome' && $messageText === 'no') {
            return $telegram->sendMessage('agree_other_bad');
        }
        if ($lastType === 'agree_pd_welcome') {
            $profile->updateAttributes(['agree_pd' => $messageText]);
            return $telegram->sendMessage('agree_rules_welcome');
        }

        if ($lastType === 'agree_rules_welcome' && $messageText === 'yes') {
            $profile->updateAttributes(['agree_rules' => 'yes']);
            return $telegram->sendMessage('main_menu');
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
        if ($messageText === 'register_receipt_photo') {
            return $telegram->sendMessage('receipt_photo_welcome');
        }
        if (ArrayHelper::isIn($messageText, ['main_menu', '/start']) && $profile->agree_other === 'no') {
            return $telegram->sendMessage('agree_other_welcome');
        }
        if (ArrayHelper::isIn($messageText, ['main_menu', '/start']) && $profile->agree_rules === 'no') {
            return $telegram->sendMessage('agree_rules_welcome');
        }
        if (ArrayHelper::isIn($messageText, ['main_menu', '/start'])) {
            return $telegram->sendMessage('main_menu');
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
                    if (ArrayHelper::isIn($infoExtention, ['jpg', 'jpeg', 'png', 'gif'])) {
                        $filePath = Yii::getAlias('@app') . '/html/uploads/receipt/' . $filename;
                        @copy($tg_file, $filePath);
                        chmod($filePath, 0777);
                        /*Отправить в АПМ*/
                        if (file_exists($filePath)) {
                            $this->saveReceipt(null, $profile, Receipt::SOURCE_MANUAL, $newReceipt, $filename);
                        } else {
                            return $telegram->sendMessage('receipt_photo_bad');
                        }
                    } else {
                        return $telegram->sendMessage('receipt_photo_bad');
                    }
                    if ($newReceipt) {
                        return $telegram->sendMessage('receipt_finish');
                    }
                    return true;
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

            if ($posts['data'] === 'image') {
                $telegram->sendMessage('receipt_photo_welcome');
                return true;
            }
            if ($posts['data'] === 'manual') {
                $telegram->sendMessage('receipt_fn_welcome');
                return true;
            }
            if (strlen($posts['data']) > 60 && strlen($posts['data']) < 80) {
                $qr = $posts['data'];
                $this->saveReceipt($qr, $profile, Receipt::SOURCE_MANUAL);
                $telegram->sendMessage('receipt_finish');
                return true;
            }

            $telegram->sendMessage('not_found');
            return true;
        }

        return false;
    }

    /**
     * @throws Exception
     */
    private function saveReceipt(string|null $qr, Profile $profile, string $source = Receipt::SOURCE_SCAN, $newReceipt = true, $image = null): void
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
        }
        if ($image) {
            $images = [$image];
            if ($receipt->photos) {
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
            if ($existReceiptQr) {
                $receipt->changeStatus(Receipt::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                    'dublicate_id' => $existReceiptQr->id,
                ]);
            }
        }
        $receipt->save(false);
    }

    public function actionMiniApp(): string
    {
        $this->layout = 'main-empty';
        Yii::$app->response->format = Response::FORMAT_HTML;
        return $this->render('mini-app');
    }

}
