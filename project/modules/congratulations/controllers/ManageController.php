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

    public function actions()
    {
        //TODO: реализовать класс CongratulationAnswerForm, добавить в модель поля answer_at, mail_id, status, user_id
        return [
            'answer' => [
                'class' => 'app\actions\AnswerAction',
                'modelClass' => Congratulation::class,
                'answerFormClass' => CongratulationAnswerForm::class,
                'messageType' => 'app\components\telegram\CongratulationAnswer',
                'mailTemplate' => 'congratulationAnswer',
            ],
        ];
    }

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
}
