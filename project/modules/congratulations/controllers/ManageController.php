<?php

namespace app\modules\congratulations\controllers;

use app\components\CRUDController;
use app\components\helpers\MyHelper;
use app\components\UniSender;
use app\modules\congratulations\models\Congratulation;
use app\modules\congratulations\models\CongratulationAnswerForm;
use app\modules\congratulations\models\CongratulationCreate;
use app\modules\congratulations\models\CongratulationIndex;
use app\modules\congratulations\models\CongratulationUpdate;
use app\modules\congratulations\models\CongratulationView;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\db\Exception;
use yii\web\NotFoundHttpException;

/**
 * CRUD actions for Congratulation model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Поздравления', //Список
        1 => 'поздравления', //добавить запись
        2 => 'поздравлении', //добавление записи
    ];

    public string $model = CongratulationView::class;
    public string $indexModel = CongratulationIndex::class;
    public string $createModel = CongratulationCreate::class;
    public string $updateModel = CongratulationUpdate::class;
    public string $editableModel = CongratulationUpdate::class;
    public string $deleteModel = Congratulation::class;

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
        /* @var $model Congratulation */
        $model = $this->findModel($id, CongratulationAnswerForm::class);
        if ($model->answer_at) {
            return $this->redirect(['manage/index']);
        }
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $mail = UniSender::sendMail($model->email, 'congratulationAnswer', [
                'Name' => $model->name,
                'Response' => $model->answer,
            ]);
            $model->answer_at = MyHelper::now();
            $model->mail_id = $mail['mail_id'];
            $model->status = Congratulation::STATUS_ANSWER;
            $model->user_id = Yii::$app->user->id;
            $model->save();
            if ($model->answer && $model->profile_id && $model->profile) {
                $model->profile->sendTelegramMessage('congratulation_answer', 'Получен ответ от оператора: «' . $model->answer . '»');
            }
        }
        return $this->render('answer', [
            'model' => $model
        ]);
    }
}
