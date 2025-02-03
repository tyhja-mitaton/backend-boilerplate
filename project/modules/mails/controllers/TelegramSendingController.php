<?php

namespace app\modules\mails\controllers;

use app\components\CRUDController;
use app\modules\mails\jobs\TelegramSenderJob;
use app\modules\mails\models\enums\SenderEventsEnum;
use app\modules\mails\models\TelegramSending\TelegramSending;
use app\modules\mails\models\TelegramSending\TelegramSendingCreate;
use app\modules\mails\models\TelegramSending\TelegramSendingIndex;
use app\modules\mails\models\TelegramSending\TelegramSendingUpdate;
use app\modules\mails\models\TelegramSendingProfile\TelegramSendingProfile;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\Response;


class TelegramSendingController extends CRUDController
{
    public array $words = [
        0 => 'Телеграм рассылка', //Список
        1 => 'рассылку', //добавить запись
        2 => 'рассылки', //добавление записи
    ];

    public array $topButtons = [
        'История всех рассылок' => '/mails/telegram-sending-history/index',
    ];

    public string $model = TelegramSending::class;
    public string $indexModel = TelegramSendingIndex::class;
    public string $createModel = TelegramSendingCreate::class;
    public string $updateModel = TelegramSendingUpdate::class;
    public string $editableModel = TelegramSendingUpdate::class;
    public string $deleteModel = TelegramSending::class;

    public function creatable(): bool
    {
        return true;
    }

    public function updatable($model): bool
    {
        return true;
    }

    public function deletable($model): bool
    {
        return true;
    }

    public function actionCreate(): Response|string
    {
        if (!$this->creatable()) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        $model = new TelegramSendingCreate();
        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->getSession()->setFlash('success', 'Запись успешно добавлено!');
                if ($model->onCreateSuccess && $result = call_user_func($model->onCreateSuccess, $this) !== false) {
                    return $result;
                }
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id): Response|string
    {
        if (!$this->updatable($this->model)) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        /* @var $model TelegramSendingUpdate */
        $model = $this->findModel($id, $this->updateModel);
        if ($model->status != TelegramSending::STATUS_SENDING) {
            if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
                Yii::$app->getSession()->setFlash('success', 'Запись успешно обновлена!');
                if ($model->onUpdateSuccess && $result = call_user_func($model->onUpdateSuccess, $this) !== false) {
                    return $result;
                }
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            Yii::$app->getSession()->setFlash('error', 'Невозможно изменить рассылку в процессе отправки!');
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function actionSend($id)
    {
        \Yii::$app->queue->push(new TelegramSenderJob(['modelId' => $id]));
        return $this->redirect(Yii::$app->request->referrer);
    }

    public function  actionStop($id)
    {
        $model = $this->findModel($id, $this->model);
        $model->status = TelegramSending::STATUS_STOPPED;
        $model->save();
        return $this->redirect(Yii::$app->request->referrer);
    }

    public function actionStart($id)
    {
        $model = $this->findModel($id, $this->model);
        $model->status = TelegramSending::STATUS_WAITING;
        $model->save();
        return $this->redirect(Yii::$app->request->referrer);
    }

    public function actionAddProfile($id, $profileId)
    {
        /** @var  $model TelegramSending */
        $model = $this->findModel($id, $this->createModel);
        if (!in_array($profileId, $model->profile_ids)) {
            $profiles = $model->profile_ids;
            $profiles[] = $profileId;
            $model->profile_ids = $profiles;
            $model->save(false);
        }
        return $this->redirect(Yii::$app->request->referrer);
    }
}
