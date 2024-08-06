<?php

namespace app\modules\congratulations\controllers;

use app\components\MainApiController;
use app\modules\congratulations\models\api\Send;
use app\modules\congratulations\models\Congratulation;
use app\modules\congratulations\models\CongratulationText;
use yii\db\ActiveRecord;
use yii\filters\AccessControl;
use yii\rest\CreateAction;
use yii\web\NotFoundHttpException;

/**
 * CRUD actions for Congratulation model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['send', 'texts', 'get'];

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['optional'] = ['send', 'texts', 'get'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['send', 'texts', 'get'],
                        'roles' => ['?', '@'],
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

    /**
     * @throws NotFoundHttpException
     */
    public function actionGet($id): ActiveRecord|Congratulation
    {
        return Congratulation::firstOrFail(['code' => $id]);
    }

    public function actionTexts(): array
    {
        return [
            'firstNames' => CongratulationText::find()->where(['type' => 'first'])->all(),
            'lastNames' => CongratulationText::find()->where(['type' => 'last'])->all(),
            'texts' => CongratulationText::find()->where(['type' => 'text'])->all(),
        ];
    }
}
