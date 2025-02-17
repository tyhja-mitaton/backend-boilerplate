<?php

namespace app\components\telegram;

use app\components\DeveloperTG;
use app\components\helpers\MyHelper;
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
use yii\base\Component;
use yii\helpers\Inflector;
use yii\helpers\Json;

class TelegramHandler extends Component
{
    const FILE_PATH = '@app//html/uploads/receipt/';
    const SUSPENDED_COUNT_LIMIT = 3;

    public DeveloperTG $devTg;
    public Telegram $telegram;

    public function init()
    {
        parent::init();
        $this->devTg = new DeveloperTG();
        $this->telegram = new Telegram();
    }

    public function process($data)
    {
        if(!$this->telegram->working){
            $this->devTg->sendMessage('Приходит коллбек бота хотя в параметрах ключ не указан');
            return true;
        }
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
            $this->clearButtons($messageId, $messageChatId);
        }

        $profile = Profile::findOne(['telegram_id' => $messageChatId]);
        $botMessageIN = BotTelegram::create($profile?->id, $messageText, $messageChatId, $messageId, 'in_text', 'in', $first_name, $username);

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
            $this->telegram->profile = $profile;
            return (new SuccessConnect($this->telegram))->execute();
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
                    $profile = ProfileCreate::create('yes', $messageChatId . '@tg.bot', $messageChatId);
                }
            }
        }
        \Yii::$app->user->identity = $profile;
        $this->telegram->profile = $profile;
        $paramPromoStartDateTime = Param::findOne(['param' => 'promoStartDateTime']);
        if ($paramPromoStartDateTime && time() < strtotime($paramPromoStartDateTime->value)) {
            (new PromoNotStart($this->telegram))->execute();
            return true;
        }
        $paramPromoFinishDateTime = Param::findOne(['param' => 'promoFinishDateTime']);
        if ($paramPromoFinishDateTime && time() > strtotime($paramPromoFinishDateTime->value)) {
            (new PromoFinish($this->telegram))->execute();
            return true;
        }
        //удаляем лишные кнопки с сообщений
        $this->removeRedundantButtons($profile);
        $botMessageIN->updateAttributes([
            'profile_id' => $profile->id
        ]);
        $lastType = $this->telegram->getLastType();
        $newReceipt = true;
        if (!in_array($lastType, ['receipt_photo_welcome', 'receipt_photo_bad']) && ($messagePhoto || $messageDocument)) {
            $lastType = 'receipt_photo_welcome';
            $newReceipt = false;
        }
        if ($messageText === 'agree_rules_welcome') {
            return (new AgreeRulesWelcome($this->telegram))->execute();
        }

        if (($lastType === 'agree_other_welcome' || $lastType === 'agree_rules_welcome') && $messageText === 'agreement') {
            if ($profile->agree_other !== 'yes' || $profile->agree_rules !== 'yes') {
                $profile->updateAttributes(['agree_rules' => 'yes', 'agree_other' => 'yes']);
            }
            return (new MainMenu($this->telegram))->execute();
        }

        if (ArrayHelper::isIn($messageText, ['main_menu', '/start']) || preg_match("/\/start [a-zA-Z0-9]+/", $messageText)) {
            if (!$profile->isAgreeOtherAndRulesYes()) {
                //return (new AgreeOtherWelcome($this->telegram))->execute();
                return (new AgreeRulesWelcome($this->telegram))->execute();
            } else {
                return (new MainMenu($this->telegram))->execute();
            }
        }

        if ($messageText === 'my_receipts' || $messageText === '/s' || $messageText === '/status') {
            return (new SendReceipts($this->telegram))->execute();
        }

        if ($messageText === 'reject_receipts') {
            return (new SendRejectReceipts($this->telegram))->execute();
        }

        if ($messageText === 'my_prizes') {
            return (new SendPrizes($this->telegram))->execute();
        }

        if($messageText === 'receipt_requirement') {
            return (new ReceiptRequirement($this->telegram))->execute();
        }

        if($messageText === 'faq_welcome') {
            return (new FAQWelcome($this->telegram))->execute();
        }

        if($messageText === 'feedback_welcome') {
            return (new FeedbackWelcome($this->telegram))->execute();
        }

        if($messageText === 'register_receipt_photo') {
            return (new ReceiptPhotoWelcome($this->telegram))->execute();
        }

        if($messageText === 'my_petcoins') {
            return (new MyPetcoins($this->telegram))->execute();
        }

        if($messageText === 'my_test') {
            return (new MyTest($this->telegram))->execute();
        }

        if(preg_match("/cat_test(\d+)_(\d+)/", $messageText, $matches)) {
            return (new CatTest($this->telegram))->execute($matches[1], $matches[2]);
        }
        if(preg_match("/cat_test(\d+)/", $messageText, $matches)) {
            return (new CatTest($this->telegram))->execute($matches[1]);
        }
        if(preg_match("/catdog_test(\d+)_(\d+)/", $messageText, $matches)) {
            return (new CatdogTest($this->telegram))->execute($matches[1], $matches[2]);
        }
        if(preg_match("/catdog_test(\d+)/", $messageText, $matches)) {
            return (new CatdogTest($this->telegram))->execute($matches[1]);
        }
        if(preg_match("/dog_test(\d+)_(\d+)/", $messageText, $matches)) {
            return (new DogTest($this->telegram))->execute($matches[1], $matches[2]);
        }
        if(preg_match("/dog_test(\d+)/", $messageText, $matches)) {
            return (new DogTest($this->telegram))->execute($matches[1]);
        }
        if($messageText === 'my_poll') {
            return (new MyPoll($this->telegram))->execute();
        }
        if($messageText === 'poll_question1') {
            return (new PollQuestion($this->telegram))->execute(1, null);
        }

        /*$textTypes = [
            //'receipt_requirement' => null,//???
            //'faq_welcome' => null,
            'req_receipt' => null,
            //'feedback_welcome' => null,
            //'agree_rules_welcome' => null,//???
            //'register_receipt_photo' => 'receipt_photo_welcome',
        ];
        foreach($textTypes as $textType => $messageType) {
            $returnData = $this->checkSendMessage($messageText, $textType, $messageType);
            if(!empty($returnData)) {
                return $returnData;
            }
        }*/

        $i = 1;
        foreach (FAQWelcome::$questions as $question) {
            if ($messageText === 'faq_question' . $i) {
                return (new FAQQuestion($this->telegram))->execute($i);
            }
            $i++;
        }

        if (!$callback_query_text && $lastType === 'feedback_welcome') {
            return $this->createFeedback($profile, $messageText);
        }
        if(!$callback_query_text && preg_match("/poll_question(\d+)/", $lastType, $matches)) {
            return (new PollQuestion($this->telegram))->execute((int)$matches[1] + 1, $messageText);
        }

        /*if ($lastType === 'receipt_photo_welcome' || $lastType === 'receipt_photo_bad') {
            if ($messagePhoto || $messageDocument) {
                $fileId = $messagePhoto ?: $messageDocument;
                $result = $this->telegram->request('getFile', ['file_id' => $fileId])->getResult();
                $result = Json::decode($result);
                if ($result && is_array($result) && strlen($result['file_path']) > 1) {
                    $images = [];
                    Receipt::processPhoto(true, [], null, $images, $this->telegram, $result, $profile, $newReceipt, $this->devTg);
                }
            }
            return true;//(new ReceiptPhotoBad($this->telegram))->execute();
        }*/

        $patterns = [
            "/^[0-9]{16}$/" => ['fn', 'receipt_fd_welcome'],
            "/^[0-9]{1,10}$/" => ['fd', 'receipt_fp_welcome'],
            "/^[0-9]{8,10}$/" => ['fp', 'receipt_date_welcome'],
            "/(0[1-9]|[12][0-9]|3[01])[\.](0[1-9]|1[012])[\.](19|20)\d\d$/" => ['date', 'receipt_time_welcome'],
            "/^(0[0-9]|1[0-9]|2[0-3])[\:](0[0-9]|1[0-9]|2[0-9]|3[0-9]|4[0-9]|5[0-9])$/" => ['time', 'receipt_sum_welcome'],
            "/^[0-9]{1,10}[\.][0-9]{2}$/" => ['sum', 'receipt_finish'],
        ];

        foreach ($patterns as $pattern => $params) {
            $returnData = $this->checkWelcomeBadMessage($profile, $messageText, $lastType, $pattern, $params[0], $params[1]);

            if (!empty($returnData)) {
                return $returnData;
            }
        }

        return (new NotFound($this->telegram))->execute();
    }

    public function processMiniApp($posts)
    {
        $paramPromoFinishDateTime = Param::findOne(['param' => 'promoFinishDateTime']);
        if ($paramPromoFinishDateTime && time() > strtotime($paramPromoFinishDateTime->value)) {
            return false;
        }
        $profile = Profile::findOne($posts['id']);

        if ($profile) {
            $this->telegram->profile = $profile;
            //удаляем лишные кнопки с сообщений
            $this->removeRedundantButtons($profile);

            if (Receipt::isMaxReceiptPerDay($profile)) {
                (new MaxReceiptsPerDay($this->telegram))->execute();
                return true;
            }
            if($profile->suspended_count >= self::SUSPENDED_COUNT_LIMIT) {
                (new SuspendedPermanently($this->telegram))->execute();
                return false;
            }
            $isWrongInRowExceeded = Receipt::isWrongInRowExceeded($profile);
            if(!empty($isWrongInRowExceeded)) {
                if($isWrongInRowExceeded == Receipt::SUSPENDED_1DAY) {
                    (new Suspended1day($this->telegram))->execute();
                } else {
                    (new SuspendedTillValidation($this->telegram))->execute();
                }
                return true;
            }

            if ($posts['data'] === 'image') {
                (new ReceiptPhotoWelcome($this->telegram))->execute();
            } elseif ($posts['data'] === 'manual') {
                (new ReceiptFnWelcome($this->telegram))->execute();
            } elseif (strlen($posts['data']) > 60 && strlen($posts['data']) < 80) {
                $qr = $posts['data'];
                $receipt = Receipt::saveModel(true, $qr, $profile, Receipt::SOURCE_MANUAL);
                if (!in_array($receipt->status, [Receipt::STATUS_APPROVED, Receipt::STATUS_REJECTED])) {
                    (new ReceiptFinish($this->telegram))->execute();
                }
            } else {
                (new NotFound($this->telegram))->execute();
            }

            return true;
        }

        return false;
    }

    private function createFeedback(Profile $profile, $messageText)
    {
        $model = new Feedback();
        $model->profile_id = $profile->id;
        $model->name = $profile->first_name;
        $model->email = $profile->email;
        $model->text = $messageText;
        $model->save(false);
        return (new FeedbackFinish($this->telegram))->execute();
    }

    private function checkSendMessage(&$messageText, $textType, $messageType = null)
    {
        $messageType = $messageType ?? $textType;
        if ($messageText === $textType) {
            $messageClass = Inflector::camelize($messageType);
            return (new $messageClass($this->telegram))->execute();
        }
    }

    private function checkWelcomeBadMessage(Profile &$profile, &$messageText, $lastType, $pattern, $lastTypeKey, $messageType)
    {
        if ($lastType === "receipt_{$lastTypeKey}_welcome" || $lastType === "receipt_{$lastTypeKey}_bad") {
            if (!preg_match($pattern, $messageText)) {
                $messageText = false;
            }
            if ($messageText === false) {
                $receiptFieldBad = Inflector::camelize("receipt_{$lastTypeKey}_bad");
                return (new $receiptFieldBad($this->telegram))->execute();
            } else {
                $profile->updateAttributes([
                    "receipt_{$lastTypeKey}" => $messageText,
                ]);
                if($messageType === 'receipt_finish') {
                    $qr = 't=' . date('Ymd', strtotime($profile->receipt_date)) . 'T' . MyHelper::onlyNumber($profile->receipt_time) . '&s=' . $profile->receipt_sum . '&fn=' . $profile->receipt_fn . '&i=' . $profile->receipt_fd . '&fp=' . $profile->receipt_fp . '&n=1';
                    Receipt::saveModel(true, $qr, $profile);
                    $profile->updateAttributes([
                        'receipt_fn' => NULL,
                        'receipt_fd' => NULL,
                        'receipt_fp' => NULL,
                        'receipt_date' => NULL,
                        'receipt_time' => NULL,
                        'receipt_sum' => NULL,
                    ]);
                    return (new ReceiptFinish($this->telegram))->execute();
                }
                $receiptFieldWelcome = Inflector::camelize($messageType);
                return (new $receiptFieldWelcome($this->telegram))->execute();
            }
        }
        return false;
    }

    private function removeRedundantButtons(Profile $profile)
    {
        $messagesResets = BotTelegram::find()->where([
            'profile_id' => $profile->id,
            'inline_reset' => 'no'
        ])->andWhere('message_id IS NOT NULL AND buttons IS NOT NULL')->all();
        foreach ($messagesResets as $messageReset) {
            $messageReset->updateAttributes(['inline_reset' => 'yes']);
            $this->telegram->request('editMessageReplyMarkup', [
                'chat_id' => $messageReset->chat_id,
                'message_id' => $messageReset->message_id,
                "reply_markup" => Json::encode([
                    'inline_keyboard' => []
                ]),
            ]);
        }
    }

    private function clearButtons($messageId, $messageChatId)
    {
        BotTelegram::updateAll(['inline_reset' => 'yes'], ['chat_id' => $messageChatId, 'message_id' => $messageId]);
        $this->telegram->request('editMessageReplyMarkup', [
            'chat_id' => $messageChatId,
            'message_id' => $messageId,
            "reply_markup" => Json::encode([
                'inline_keyboard' => []
            ]),
        ]);
    }
}