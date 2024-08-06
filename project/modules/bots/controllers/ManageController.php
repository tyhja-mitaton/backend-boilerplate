<?php

namespace app\modules\bots\controllers;

use app\components\CRUDController;
use app\components\helpers\MyHelper;
use app\components\UniSender;
use app\modules\bots\models\Bot;
use app\modules\bots\models\BotAnswerForm;
use app\modules\bots\models\BotCreate;
use app\modules\bots\models\BotIndex;
use app\modules\bots\models\BotUpdate;
use app\modules\bots\models\BotView;
use Yii;

/**
 * CRUD actions for Bot model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'ОС', //Список
        1 => 'ОС', //добавить запись
        2 => 'ОС', //добавление записи
    ];

    public string $model = BotView::class;
    public string $indexModel = BotIndex::class;
    public string $createModel = BotCreate::class;
    public string $updateModel = BotUpdate::class;
    public string $editableModel = BotUpdate::class;
    public string $deleteModel = Bot::class;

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

    public function actionAnswer($id)
    {
        /* @var $model Bot */
        $model = $this->findModel($id, BotAnswerForm::class);
        if ($model->answer_at) {
            return $this->redirect(['manage/index']);
        }
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $mail = UniSender::sendMail($model->email, 'botAnswer', [
                'Name' => $model->name,
                'Response' => $model->answer,
            ]);
            $model->answer_at = MyHelper::now();
            $model->mail_id = $mail['mail_id'];
            $model->status = Bot::STATUS_ANSWER;
            $model->user_id = Yii::$app->user->id;
            $model->save();
        }
        return $this->render('answer', [
            'model' => $model
        ]);
    }
}
