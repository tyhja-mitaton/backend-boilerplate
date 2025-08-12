<?php

namespace app\modules\profiles\controllers;

use app\components\CRUDController;
use app\modules\bots\models\BotTelegram;
use app\modules\feedbacks\models\Feedback;
use app\modules\logs\models\Log;
use app\modules\mails\models\Mail;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileCreate;
use app\modules\profiles\models\ProfileIndex;
use app\modules\profiles\models\ProfileUpdate;
use app\modules\purchase\models\Purchase;
use app\modules\receipts\models\Receipt;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/**
 * CRUD actions for Profile model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Участники', //Список
        1 => 'участника', //добавить запись
        2 => 'участника', //добавление записи
    ];

    public array $topButtons = [
        'Визиты' => '/profiles/visit',
    ];

    public string $model = Profile::class;
    public string $indexModel = ProfileIndex::class;
    public string $createModel = ProfileCreate::class;
    public string $updateModel = ProfileUpdate::class;
    public string $editableModel = ProfileUpdate::class;
    public string $deleteModel = Profile::class;

    public function deletable($model): bool
    {
        return false;
    }

    public function viewButtonsConfig($model): array
    {
        $buttons = parent::viewButtonsConfig($model);
        $buttons['delete']['url'] = ['delete-profile', 'id' => $model->id];
        $buttons['delete']['visible'] = true;
        return $buttons;
    }

    public function actionDeleteProfile($id)
    {
        $profile = Profile::findOne($id);
        if (!$profile) {
            $this->redirect(\Yii::$app->request->referrer);
        }
        BotTelegram::deleteAll(['profile_id' => $id]);
        Feedback::deleteAll(['profile_id' => $id]);
        Log::deleteAll(['profile_id' => $id]);
        Mail::deleteAll(['profile_id' => $id]);
        Prize::deleteAll(['profile_id' => $id]);
        Receipt::deleteAll(['profile_id' => $id]);
        Purchase::deleteAll(['profile_id' => $id]);
        $profile->delete();
        return $this->redirect(['index']);
    }
}
