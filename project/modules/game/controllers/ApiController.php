<?php

namespace app\modules\game\controllers;

use app\components\MainApiController;
use app\modules\bots\models\api\Send;
use app\modules\game\models\api\GameForm;
use app\modules\game\models\api\GameResource;
use app\modules\game\models\Game;
use Yii;
use yii\filters\AccessControl;
use yii\rest\CreateAction;
use yii\rest\IndexAction;
use yii\rest\ViewAction;

/**
 * CRUD actions for Game model.
 */
class ApiController extends MainApiController
{

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ])
            ],
        ]);
    }

    /**
     * @inheritDoc
     */
    public function actions(): array
    {
        return [
            'answer' => [
                'class' => CreateAction::class,
                'modelClass' => GameForm::class,
            ],
            'get-answer' => [
                'class' => ViewAction::class,
                'modelClass' => GameResource::class,
                'findModel' => function ($id) {
                    return GameResource::findOne(['question_number' => $id, 'profile_id' => Yii::$app->user->id]);
                }
            ],
            'get-user-answers' => [
                'class' => IndexAction::class,
                'modelClass' => GameResource::class,
                'prepareSearchQuery' => function () {
                    return GameResource::find()->where(['profile_id' => Yii::$app->user->id]);
                },
                'dataFilter' => null,
                'pagination' => false,
                'sort' => ['defaultOrder' => ['question_number' => SORT_ASC]],
            ]
        ];
    }
}
