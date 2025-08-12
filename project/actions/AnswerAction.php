<?php

namespace app\actions;

use app\components\helpers\MyHelper;
use app\components\UniSender;
use app\modules\congratulations\models\Congratulation;
use app\modules\feedbacks\models\Feedback;
use Yii;
use yii\base\Action;
use yii\helpers\Inflector;

class AnswerAction extends Action
{
    public $modelClass;
    public $answerFormClass;
    public $messageType;
    public $mailTemplate;
    public $notificationEnabled = true;

    /**
     * @throws Exception
     * @throws GuzzleException
     * @throws NotFoundHttpException
     */
    public function run($id)
    {
        /* @var $model Feedback|Congratulation|Bot */
         $model = $this->controller->findModel($id, $this->answerFormClass);
        if ($model->answer_at) {
            return $this->controller->redirect(['manage/index']);
        }
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $mail = UniSender::sendMail($model->email, $this->mailTemplate, [
                'Name' => $model->name,
                'Response' => $model->answer,
            ]);
            $model->answer_at = MyHelper::now();
            $model->mail_id = $mail['mail_id'];
            $model->status = $this->modelClass::STATUS_ANSWER;
            $model->user_id = Yii::$app->user->id;
            $model->save();
            if ($this->notificationEnabled && $model->answer && $model->profile_id && $model->profile) {
                $messageClass = 'app\components\telegram\messages\\'. Inflector::camelize($this->messageType);
                $model->profile->sendTelegramMessage($messageClass, 'Получен ответ от оператора: «' . $model->answer . '»');
            }
        }
        return $this->controller->render('answer', [
            'model' => $model
        ]);
    }
}