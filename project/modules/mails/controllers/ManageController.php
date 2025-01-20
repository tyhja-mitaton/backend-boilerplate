<?php

namespace app\modules\mails\controllers;

use app\components\CRUDController;
use app\components\UniSender;
use app\modules\mails\models\Mail;
use app\modules\mails\models\TelegramSendingCreate;
use app\modules\mails\models\TelegramSendinglIndex;
use app\modules\mails\models\TelegramSending\TelegramSendingUpdate;
use app\modules\mails\models\MailWebhook;
use app\modules\mails\models\SenderForm;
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
    public string $indexModel = TelegramSendinglIndex::class;
    public string $createModel = TelegramSendingCreate::class;
    public string $updateModel = TelegramSendingUpdate::class;
    public string $editableModel = TelegramSendingUpdate::class;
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
                MailWebhook::createNew($model->project_key, $url);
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
