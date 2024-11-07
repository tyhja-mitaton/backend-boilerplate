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

    public function execute(...$params)
    {
        return $this->send($params[0], $params[1] ?? '', $params[2] ?? []);
    }

    /**
     * @throws Exception
     */
    private function send($type, $text = '', $exBody = []): ServerResponse|bool
    {
        $chat_id = $this->telegram->profile->telegram_id;
        if (!$chat_id) {
            return false;
        }

        $body = $this->telegram->getBodyMessageByType($type, $text, $exBody);

        if (ArrayHelper::keyExists('type', $body) && $body['type'] === 'photo') {
            $telegramResponse = $this->telegram->request('sendPhoto', [
                'chat_id' => $chat_id,
                "caption" => $body['text'],
                'photo' => 'images/' . $body['photo'] . "?t=" . time(),
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);

        } elseif ($type === 'agree_other_welcome') {
            $telegramResponse = $this->telegram->request('sendPhoto', [
                'chat_id' => $chat_id,
                "caption" => $body['text'],
                'photo' => Url::to([self::MESSAGE_IMAGE_PATH, 't' => time()], 'https'),
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);
            $body2 = $this->telegram->getBodyMessageByType('agree_rules_welcome');
            $telegramResponse = $this->telegram->request('sendMessage', [
                'chat_id' => $chat_id,
                'text' => $body2['text'],
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body2) ? $body2['buttons'] : []
                )),
            ]);
        } else {
            $telegramResponse = $this->telegram->request('sendMessage', [
                'chat_id' => $chat_id,
                "text" => $body['text'],
                'parse_mode' => "html",
                'reply_markup' => Json::encode(array(
                    'inline_keyboard' => ArrayHelper::keyExists('buttons', $body) ? $body['buttons'] : []
                )),
            ]);
        }

        $this->telegram->saveRequest($type, $body, $telegramResponse);

        return $telegramResponse;
    }
}