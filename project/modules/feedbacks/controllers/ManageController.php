<?php

namespace app\modules\feedbacks\controllers;

use app\components\CRUDController;
use app\modules\feedbacks\models\Feedback;
use app\modules\feedbacks\models\FeedbackAnswerForm;
use app\modules\feedbacks\models\FeedbackCreate;
use app\modules\feedbacks\models\FeedbackIndex;
use app\modules\feedbacks\models\FeedbackUpdate;
use app\modules\feedbacks\models\FeedbackView;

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

    public function actions()
    {
        return [
            'answer' => [
                'class' => 'app\actions\AnswerAction',
                'modelClass' => Feedback::class,
                'answerFormClass' => FeedbackAnswerForm::class,
                'messageType' => 'feedback_answer',
                'mailTemplate' => 'feedbackAnswer',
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
