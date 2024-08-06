<?php

namespace app\modules\mails\controllers;

use app\modules\mails\models\Mail;
use app\modules\mails\models\MailEvent;
use app\modules\profiles\models\Profile;
use Yii;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\rest\Controller;
use yii\rest\Serializer;
use yii\web\JsonParser;
use yii\web\Request;
use yii\web\Response;

/**
 */
class UnisenderController extends Controller
{
    /**
     * @throws yii\base\InvalidConfigException
     */
    public function actionWebhook(): string
    {
        $request = Yii::$app->getRequest();
        $request->parsers = [
            'application/json' => JsonParser::class,
        ];
        $request->enableCookieValidation = false;

        $data = Yii::$app->getRequest()->getBodyParams();
        if (empty($data)) {
            $data = Yii::$app->getRequest()->getQueryParams();
        }
        if (ArrayHelper::keyExists('events_by_user', $data)){
            foreach ($data['events_by_user'][0]['events'] as $event) {
                $existMail = Mail::find()->andWhere(['job_id' => $event['event_data']['job_id']])->one();
                if ($existMail) {
                    $status = $event['event_data']['status'];
                    $status_time = strtotime($event['event_data']['event_time']) + 3600 * 3;
                    if (array_key_exists($status, $existMail->attributes)) {
                        $existMail->updateAttributes([
                            $status => 'yes',
                            $status . '_at' => date('Y-m-d H:i:s', $status_time),
                        ]);
                        $mailEvent = new MailEvent();
                        $mailEvent->mail_id = $existMail->id;
                        $mailEvent->status = $status;
                        $mailEvent->status_at = date('Y-m-d H:i:s', $status_time);
                        $mailEvent->data = Json::encode($event);
                        $mailEvent->save();
                    }
                }
            }
        }
        Yii::$app->response->format = Response::FORMAT_RAW;
        return 'ok';
    }
}
