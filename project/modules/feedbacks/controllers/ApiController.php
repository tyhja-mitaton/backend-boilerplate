<?php

namespace app\modules\feedbacks\controllers;

use app\components\MainApiController;
use app\modules\feedbacks\models\api\Send;
use yii\filters\AccessControl;
use yii\rest\CreateAction;

/**
 * CRUD actions for Feedback model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['send'];

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['optional'] = ['send'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['send'],
                        'roles' => ['?','@'],
                    ],
                ])
            ],
        ]);
    }

    /**
     * @return array[]
     */
    public function actions(): array
    {
        return [
            'send' => [
                'class' => CreateAction::class,
                'modelClass' => Send::class,
            ],
        ];
    }

}
