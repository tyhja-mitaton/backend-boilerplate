<?php

namespace app\modules\purchase\controllers;

use app\components\MainApiController;
use app\modules\bots\models\api\Send;
use app\modules\purchase\models\api\PurchaseForm;
use app\modules\purchase\models\api\PurchaseResource;
use app\modules\purchase\models\Purchase;
use Yii;
use yii\filters\AccessControl;
use yii\rest\CreateAction;
use yii\rest\IndexAction;
use yii\rest\ViewAction;

/**
 * CRUD actions for Quest model.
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
            'add-button' => [
                'class' => CreateAction::class,
                'modelClass' => PurchaseForm::class,
            ],
            'get-user-buttons' => [
                'class' => IndexAction::class,
                'modelClass' => PurchaseResource::class,
                'prepareSearchQuery' => function () {
                    return PurchaseResource::find()->where(['telegram_id' => Yii::$app->user->telegram_id]);
                },
                'dataFilter' => null,
                'pagination' => false,
                'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            ]
        ];
    }
}
