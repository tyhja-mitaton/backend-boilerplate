<?php

namespace app\modules\mails\controllers;

use app\components\CRUDController;
use app\components\UniSender;
use app\modules\mails\models\Mail;
use app\modules\mails\models\MailCreate;
use app\modules\mails\models\MailIndex;
use app\modules\mails\models\MailUpdate;
use app\modules\mails\models\MailWebhook;
use app\modules\mails\models\SenderForm;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Yii;
use yii\web\UploadedFile;

/**
 * CRUD actions for Mail model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Письма', //Список
        1 => 'письмо', //добавить запись
        2 => 'письмо', //добавление записи
    ];

    public array $topButtons = [
        'Отправить письмо' => '/mails/manage/sender',
    ];

    public string $model = Mail::class;
    public string $indexModel = MailIndex::class;
    public string $createModel = MailCreate::class;
    public string $updateModel = MailUpdate::class;
    public string $editableModel = MailUpdate::class;
    public string $deleteModel = Mail::class;

    public function creatable(): bool
    {
        return false;
    }

    public function updatable($model): bool
    {
        return false;
    }

    public function deletable($model): bool
    {
        return false;
    }

    /**
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function actionSender()
    {
        $model = new SenderForm();
        $request = Yii::$app->request;
        if ($request->isPost && $model->load($request->post())) {
            $url = Yii::$app->urlManager->createAbsoluteUrl('mails/unisender/webhook');
            $webHook = MailWebhook::find()->where(['project_key' => $model->project_key, 'url' => $url])->one();
            if (!$webHook) {
                try {
                    $client = new Client();
                    $headers = [
                        'X-API-KEY' => $model->project_key,
                        'Content-Type' => 'application/json'
                    ];
                    $body = '{
  "url": "' . $url . '",
  "status": "active",
  "event_format": "json_post",
  "delivery_info": 0,
  "single_event": 0,
  "max_parallel": 10,
  "events": {
    "spam_block": [
      "*"
    ],
    "email_status": [
      "delivered",
      "opened",
      "clicked",
      "unsubscribed",
      "soft_bounced",
      "hard_bounced",
      "spam"
    ]
  }
}';
                    $request = new Request('POST', 'https://go2.unisender.ru/ru/transactional/api/v1/webhook/set.json', $headers, $body);
                    $res = $client->sendAsync($request)->wait();
                    $webHook = new MailWebhook();
                    $webHook->project_key = $model->project_key;
                    $webHook->url = $url;
                    $webHook->user_id = Yii::$app->user->id;
                    $webHook->save();
                } catch (\Exception $exception) {
                    Yii::error($exception);
                }
            }
            $attachments = [];
            $params = [];
            for ($i = 1; $i <= 5; $i++) {
                $f1 = 'param' . $i;
                $f2 = 'value' . $i;
                if ($model->{$f1} != '' && $model->{$f2} != '') {
                    $params[$model->{$f1}] = $model->{$f2};
                }
            }
            $model->file = UploadedFile::getInstance($model, 'file');
            if ($model->file) {
                $attachments = [
                    [
                        'type' => mime_content_type($model->file->tempName),
                        'name' => $model->file->name,
                        'content' => base64_encode(file_get_contents($model->file->tempName))
                    ]
                ];
            }
            UniSender::sendMailProjectKey($model->project_key, $model->email, $model->template, $params, $attachments, null, Yii::$app->user->id);
            Yii::$app->getSession()->setFlash('success', 'Письмо отправлено!');
            return $this->redirect(['manage/index']);
        } else {
            $model->project_key = Yii::$app->params['uniSender']['apiKeys']['project'];
        }
        return $this->render('sender', ['model' => $model]);
    }
}
