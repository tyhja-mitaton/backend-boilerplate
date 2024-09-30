<?php

namespace app\modules\feedbacks\controllers;

use app\components\CRUDController;
use app\components\helpers\MyHelper;
use app\components\UniSender;
use app\modules\feedbacks\models\Feedback;
use app\modules\feedbacks\models\FeedbackAnswerForm;
use app\modules\feedbacks\models\FeedbackCreate;
use app\modules\feedbacks\models\FeedbackIndex;
use app\modules\feedbacks\models\FeedbackUpdate;
use app\modules\feedbacks\models\FeedbackView;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\db\Exception;
use yii\web\NotFoundHttpException;

/**
 * CRUD actions for Feedback model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'ОС', //Список
        1 => 'ОС', //добавить запись
        2 => 'ОС', //добавление записи
    ];

    public string $model = FeedbackView::class;
    public string $indexModel = FeedbackIndex::class;
    public string $createModel = FeedbackCreate::class;
    public string $updateModel = FeedbackUpdate::class;
    public string $editableModel = FeedbackUpdate::class;
    public string $deleteModel = Feedback::class;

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
     * @throws Exception
     * @throws GuzzleException
     * @throws NotFoundHttpException
     */
    public function actionAnswer($id)
    {
        /* @var $model Feedback */
        $model = $this->findModel($id, FeedbackAnswerForm::class);
        if ($model->answer_at) {
            return $this->redirect(['manage/index']);
        }
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $mail = UniSender::sendMail($model->email, 'feedbackAnswer', [
                'Name' => $model->name,
                'Response' => $model->answer,
            ]);
            $model->answer_at = MyHelper::now();
            $model->mail_id = $mail['mail_id'];
            $model->status = Feedback::STATUS_ANSWER;
            $model->user_id = Yii::$app->user->id;
            $model->save();
            if ($model->answer && $model->profile_id && $model->profile) {
                $model->profile->sendTelegramMessage('feedback_answer', 'Получен ответ от оператора: «' . $model->answer . '»');
            }
        }
        return $this->render('answer', [
            'model' => $model
        ]);
    }
}
