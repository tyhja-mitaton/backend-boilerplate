<?php

namespace app\components\telegram;

use app\extensions\dicr\helper\ArrayHelper;
use yii\db\Exception;
use yii\helpers\Json;
use yii\helpers\Url;
use Longman\TelegramBot\Entities\ServerResponse;

class SendMessage extends Command
{
    const MESSAGE_IMAGE_PATH = '/images/message.jpg';

    private $chatId;

    public function execute(...$params)
    {
        return $this->send($params[0], $params[1] ?? '', $params[2] ?? []);
    }

    /**
     * @throws Exception
     */
    private function send($type, $text = '', $exBody = []): ServerResponse|bool
    {
        $this->chatId = $this->telegram->profile->telegram_id;
        if (!$this->chatId) {
            return false;
        }

        $body = $this->telegram->getBodyMessageByType($type, $text, $exBody);

        if (ArrayHelper::keyExists('type', $body) && $body['type'] === 'photo') {
            $telegramResponse = $this->sendPhoto($body, 'images/' . $body['photo'] . "?t=" . time());

        } elseif ($type === 'agree_other_welcome') {
            $this->sendPhoto($body, Url::to([self::MESSAGE_IMAGE_PATH, 't' => time()], 'https'));
            $bodyAgreeRules = $this->telegram->getBodyMessageByType('agree_rules_welcome');
            $telegramResponse = $this->sendMessage($bodyAgreeRules);
        } else {
            $telegramResponse = $this->sendMessage($body);
        }

        $this->telegram->saveRequest($type, $body, $telegramResponse);

        return $telegramResponse;
    }

    private function sendPhoto($body, $url)
    {
        return $this->telegram->request('sendPhoto', [
            'chat_id' => $this->chatId,
            "caption" => $body['text'],
            'photo' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
            )),
        ]);
    }
    private function sendMessage($body)
    {
        return $this->telegram->request('sendMessage', [
            'chat_id' => $this->chatId,
            'text' => $body['text'],
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
            )),
        ]);
    }
}