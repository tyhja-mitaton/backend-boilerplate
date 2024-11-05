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

    public function actions()
    {
        //TODO: реализовать классы BotAnswerForm, Bot
        return [
            'answer' => [
                'class' => 'app\actions\AnswerAction',
                'modelClass' => Bot::class,
                'answerFormClass' => BotAnswerForm::class,
                'messageType' => 'bot_answer',
                'mailTemplate' => 'botAnswer',
                'notificationEnabled' => false,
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
