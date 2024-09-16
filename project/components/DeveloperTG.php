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
            'chat_id' => 664427972,
            'text' => $res . $text,
            'parse_mode' => $parse_mode
        ]);

        try {
            $request = new Request('POST', 'https://api.telegram.org/bot6394090129:AAHmtPX1Eldseo0-fcp_a7YGw5CqefAZIuc/sendMessage', $headers, $body);
            return $client->send($request);
        } catch (GuzzleException $e) {
            Yii::error($body . $e->getMessage());
        }

    }
}