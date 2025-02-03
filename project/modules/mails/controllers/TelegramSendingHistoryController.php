<?php

namespace app\modules\mails\controllers;

use app\components\CRUDController;
use app\components\UniSender;
use app\modules\mails\models\Mail;
use app\modules\mails\models\TelegramSending\TelegramSendingUpdate;
use app\modules\mails\models\MailWebhook;
use app\modules\mails\models\SenderForm;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\mails\models\TelegramSending\TelegramSendingCreate;
use app\modules\mails\models\TelegramSending\TelegramSendingIndex;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfile;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfileCreate;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfileIndex;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfileUpdate;
use Yii;
use yii\web\UploadedFile;


class TelegramSendingHistoryController extends CRUDController
{
    public array $words = [
        0 => 'История Телеграм рассылки', //Список
        1 => 'рассылку профилю', //добавить запись
        2 => 'рассылки профилю', //добавление записи
    ];

    public string $model = TelegramSendingProfile::class;
    public string $indexModel = TelegramSendingProfileIndex::class;
    public string $createModel = TelegramSendingProfileCreate::class;
    public string $updateModel = TelegramSendingProfileUpdate::class;
    public string $editableModel = TelegramSendingUpdate::class;
    public string $deleteModel = TelegramSendingProfile::class;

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
     * @param $id
     * @return \yii\web\Response
     * @throws \yii\db\Exception
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionResend($id)
    {
        $model = TelegramSendingProfile::findOne($id);
        if (!$model) {
            throw new \yii\web\NotFoundHttpException();
        }
        $newModel = new TelegramSendingProfile();
        $newModel->attributes = $model->attributes;
        $newModel->status = TelegramSendingProfile::STATUS_NEW;
        $newModel->save();
        if ($newModel->send()) {
            $newModel->updateAttributes(['status' => TelegramSendingProfile::STATUS_SUCCESS]);
        } else {
            $newModel->updateAttributes(['status' => TelegramSendingProfile::STATUS_ERROR]);
        }
        $newModel->save();

        return $this->redirect(Yii::$app->request->referrer);
    }
}
