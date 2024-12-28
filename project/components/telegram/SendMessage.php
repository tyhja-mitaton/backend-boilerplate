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

    protected string $text = '';
    protected array $buttons = [];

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
        $this->text = $text;

        $body = $this->telegram->getBodyMessageByType($type, $text, $exBody);
        $this->buttons = $body['buttons'];

        if (ArrayHelper::keyExists('type', $body) && $body['type'] === 'photo') {
            $telegramResponse = $this->sendPhoto($body, 'images/' . $body['photo'] . "?t=" . time());

        } elseif ($type === 'agree_other_welcome') {
            $this->sendPhoto($body, Url::to([self::MESSAGE_IMAGE_PATH, 't' => time()], 'https'));
            //$bodyAgreeRules = $this->telegram->getBodyMessageByType('agree_rules_welcome');
            //$telegramResponse = $this->sendMessage($bodyAgreeRules);
            $telegramResponse = (new AgreeOtherWelcome($this->telegram))->execute();
        } else {
            $telegramResponse = $this->sendMessage();
        }

        $this->telegram->saveRequest($type, $body, $telegramResponse);

        return $telegramResponse;
    }

    private function sendPhoto($body, $url)
    {
        return $this->telegram->request('sendPhoto', [
            'chat_id' => $this->chatId,
            "caption" => $this->text,
            'photo' => $url,
            'parse_mode' => "html",
            'reply_markup' => Json::encode(array(
                'inline_keyboard' => $this->buttons
            )),
        ]);
    }
}