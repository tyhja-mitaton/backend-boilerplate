<?php

namespace app\modules\receipts\controllers;

use app\components\graylog\GrayLogger;
use app\components\helpers\MyHelper;
use app\components\MainApiController;
use app\modules\params\models\Param;
use app\modules\receipts\models\api\ProfileReceipt;
use app\modules\receipts\models\api\WidgetReceipt;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\fns\ReceiptMain;
use app\modules\receipts\models\Receipt;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\data\ActiveDataFilter;
use yii\db\ActiveQuery;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\imagine\Image;
use yii\log\Logger;
use yii\rest\IndexAction;

/**
 * CRUD actions for Receipt model.
 */
class ApiController extends MainApiController
{
    public $logExceptActions = ['profile-receipts', 'load-batch-receipt'];

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $exceptActions = ['widget-receipt', 'load-batch-receipt'];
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
                        'actions' => ['profile-receipts'],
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
            'profile-receipts' => [
                'class' => IndexAction::class,
                'modelClass' => ProfileReceipt::class,
                'dataFilter' => [
                    'class' => ActiveDataFilter::class,
                    'searchModel' => ProfileReceipt::class,
                ],
                'prepareSearchQuery' => function (ActiveQuery $query, array $requestParams) {
                    $query->andWhere(['profile_id' => Yii::$app->user->id]);
                    return $query;
                },
            ],
        ];
    }

    /**
     * @throws GuzzleException
     */
    public function actionWidgetReceipt(): WidgetReceipt|array
    {
        return WidgetReceipt::saveModel(false);
    }

    /*public function actionLoadBatchReceipt()
    {
        $post = Yii::$app->request->post();
        $count = 0;
        foreach ($post['receiptsQr'] as $receiptQr) {
            $profile = Profile::find()->orderBy('RAND()')->one();
            $model = new Receipt();

            $hash = 'test_batch_load_receipts';
            $hash = $profile->generateFingerprint($hash);
            if (!$profile->fingerprint) {
                $profile->updateAttributes([
                    'fingerprint' => $hash,
                ]);
            } else {
                $hashs = explode(',', $profile->fingerprint);
                if (!in_array($hash, $hashs, true)) {
                    $hashs[] = $hash;
                }

                $profile->updateAttributes([
                    'fingerprint' => trim(implode(',', $hashs), ",")
                ]);
            }

            $model->profile_id = $profile->id;
            $model->hash = $hash;
            $model->source_data = Json::encode($receiptQr);
            $model->qr = $receiptQr;
            $model->ip = Yii::$app->request->userIP;

            if ($model->qr && strlen($model->qr) >= 2) {
                $parseQR = Receipt::parseQR($model->qr);
                $buy_at = date('Y-m-d H:i:s', strtotime($parseQR['date']));
                $model->qr = $parseQR['qr'];
                $model->sum = $parseQR['sum'];
                $model->buy_at = $buy_at;
                $existReceiptQr = Receipt::find()->andWhere(['qr' => $model->qr])->one();

                if ($existReceiptQr) {
                    $model->save(false);
                    $model->changeStatus(Receipt::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                        'dublicate_id' => $existReceiptQr->id,
                    ]);
                    $model->save(false);
                    continue;
                }
            }

            $model->save(false);
            try {
                $model->checkFns();
                $count++;
            } catch (\Exception $e) {
                $model->changeStatus(
                    Receipt::STATUS_REJECTED,
                    "Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки."
                );
            }
        }

        Yii::$app->response->setStatusCode(200);
        Yii::$app->response->data = [
            'status' => 'success',
            'result' => [
                'approved' => $count,
            ],
            'message' => 'Успешно загружено ' . $count . ' чеков',
        ];
    }*/
}
