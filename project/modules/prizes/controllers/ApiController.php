<?php

namespace app\modules\prizes\controllers;

use app\components\MainApiController;
use app\modules\prizes\models\api\ProfilePrizes;
use app\modules\prizes\models\api\Winners;
use app\modules\prizes\models\Prize;
use Yii;
use yii\data\ActiveDataFilter;
use yii\db\ActiveQuery;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\rest\IndexAction;
use yii\web\NotFoundHttpException;

/**
 * CRUD actions for Prize model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['winners'];//'profile-prizes'

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $exceptActions = ['winners'];
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['except'] = $exceptActions;
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'except' => $exceptActions,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => $exceptActions,
                        'roles' => ['?'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['profile-prizes', 'push'],
                        'roles' => ['@'],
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
            'winners' => [
                'class' => IndexAction::class,
                'modelClass' => Winners::class,
                'dataFilter' => [
                    'class' => ActiveDataFilter::class,
                    'searchModel' => Winners::class,
                ],
                'prepareSearchQuery' => function (ActiveQuery $query, array $requestParams) {
                    $df = Yii::createObject([
                        'class' => ActiveDataFilter::class,
                        'searchModel' => Winners::class,
                        'attributeMap' => [
                            'category' => 't.category',
                            'use_at' => 't.use_at',
                            'type' => 't.type',
                            'user_email' => 'p.email',
                        ],
                    ]);

                    $df->load($requestParams);
                    $query->alias('t');
                    $query->joinWith(['profile p']);
                    $query->where($df->build() ?: []);
                    $query->andWhere(['t.status' => Prize::STATUS_APPROVED]);
//                    $query->andWhere(['!=', 't.category', Prize::CATEGORY_GUARANTEED]);
                    $query->orderBy('use_at DESC');
                    return $query;
                },
            ],
            'profile-prizes' => [
                'class' => IndexAction::class,
                'modelClass' => ProfilePrizes::class,
                'dataFilter' => [
                    'class' => ActiveDataFilter::class,
                    'searchModel' => ProfilePrizes::class,
                ],
                'prepareSearchQuery' => function (ActiveQuery $query, array $requestParams) {
                    $query->andWhere(['profile_id' => Yii::$app->user->id]);
                    $query->andWhere(['status' => Prize::STATUS_APPROVED]);
                    $query->orderBy('use_at DESC');
                    return $query;
                },
            ],
        ];
    }

    /**
     * @throws NotFoundHttpException
     */
    public function actionPush($id): bool
    {
        $prize = Prize::find()->where(['id' => $id, 'profile_id' => Yii::$app->user->id])->one();
        if ($prize) {
            $prize->updateAttributes(['push' => 'yes']);
            return true;
        }
        throw new NotFoundHttpException('Not found');
    }
}
