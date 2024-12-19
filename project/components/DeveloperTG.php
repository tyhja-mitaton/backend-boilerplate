<?php

namespace app\components;

use app\modules\params\models\Param;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Yii;
use yii\base\Model;
use yii\helpers\Json;

/**
 * Class DbTarget An Enhanced DB Target for Yii2 Log Component.
 *
 * @property double $requestedAt
 */
class DeveloperTG extends Model
{
    const URL_TG_BOT = 'https://api.telegram.org/bot';

    public function sendMessage($text, $parse_mode = 'html'): Response
    {
        $projectName = Param::find()->where(['param' => 'projectName'])->one();
        $projectName = $projectName ? $projectName->value . ': ' : 'Не указан';
        $res = 'Хост: ' . Yii::$app->request->getHostName() . "\n";
        $res .= 'Сервер: ' . Yii::$app->request->getServerName() . "\n";
        $res .= 'Проект: ' . $projectName . "\n";
        $client = new Client();
        $headers = [
            'Content-Type' => 'application/json'
        ];
        $body = Json::encode([
            'chat_id' => Yii::$app->params['telegram']['chatId'],
            'text' => $res . $text,
            'parse_mode' => $parse_mode
        ]);

        try {
            if (!empty(Yii::$app->params['telegram']['logBotToken'])) {
                $request = new Request('POST', self::URL_TG_BOT . Yii::$app->params['telegram']['logBotToken'] . '/sendMessage', $headers, $body);
                return $client->send($request);
            }
            Yii::error($body);
        } catch (GuzzleException $e) {
            Yii::error($body . $e->getMessage());
        }
        return new Response();
    }
}