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
        $model = new WidgetReceipt();
        $post = Yii::$app->request->post();
        $model->load($post, '');
        $profile = Profile::findOne(['promocode' => $model->userUuid]);

        if (!$profile) {
            Yii::$app->response->setStatusCode(422);
            return ['userFacingMessage' => 'Пользователь не найден'];
        }
        $dateStart = Param::getParam('promoStartDateTime');
        $dateEnd = Param::getParam('promoFinishDateTime');
        //Акция завершена
        if (time() < strtotime($dateStart) || time() > strtotime($dateEnd)) {
            Yii::$app->response->setStatusCode(422);
            return ['userFacingMessage' => 'Акция завершена!'];
        }
        if ($profile->status !== Profile::STATUS_ACTIVE) {
            Yii::$app->response->setStatusCode(422);
            return [
                'userFacingMessage' => 'Регистрация чеков недоступна.',
                'code' => 'blocked'
            ];
        }

        try {
            $meta = Json::decode($model->meta);
        } catch (\Exception $e) {
            Yii::$app->response->setStatusCode(422);
            return [
                'userFacingMessage' => 'Неверный формат данных.',
                'code' => 'bad_meta'
            ];
        }

        $hash = null;
        if (is_array($meta) && ArrayHelper::keyExists('hash', $meta) && $meta['hash'] != '') {
            $hash = $meta['hash'];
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
        }

        $model->profile_id = $profile->id;
        $model->hash = $hash;
        $model->source_data = Json::encode($post);
        $model->qr = $model->qrAsString;

        $images = [];
        if (ArrayHelper::keyExists('photos', $_FILES) && is_array($photos = $_FILES['photos']) && isset($photos['name'])) {
            foreach ($photos['name'] as $key => $file) {
                $fileExtention = pathinfo($photos['name'][$key], PATHINFO_EXTENSION);
                if (in_array(mb_strtolower($fileExtention), [
                    'jpg',
                    'jpeg',
                    'png',
                    'gif',
                ])) {

                    $imageName = substr(md5($photos['name'][$key] . microtime()), 0, 27) . '.' . $fileExtention;
                    if (!$photos['tmp_name'][$key]) {
                        Yii::$app->response->setStatusCode(422);
                        return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '101'];
                    }
                    try {
                        $image = fopen($photos['tmp_name'][$key], 'rb');
                        Image::resize($image, 1920, 1920)
                            ->save(Yii::getAlias('@app') . '/html/uploads/receipt/' . $imageName);
                    } catch (\Throwable $e) {
                        Yii::$app->response->setStatusCode(201);
                        Yii::error([$e->getCode(), $e->getMessage(), $e->getFile(), $e->getTraceAsString()]);
                        Yii::$app->response->setStatusCode(422);
                        return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '102'];
                    }

                    $images[] = $imageName;
                }
            }
            $model->photos = Json::encode($images);

            if (strlen($model->photos) < 10 && !$model->qr) {
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Не удалось загрузить изображение, попробуйте снова или загрузите другое изображение.', 'error_code' => '103'];
            }

            foreach ($images as $img) {
                $qrInfo = MyHelper::BarcodeProcess(Url::home(true) . 'uploads/receipt/' . $img);

                if (strlen($qrInfo) > 60) {
                    $qrInfo = str_replace('&amp;', '&', $qrInfo);
                    $model->qr = $qrInfo;
                    break;
                }
            }
        }
        $buy_at = false;
        $dubl = false;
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
                $dubl = true;
                //Возвращаем ошибку если чек был зареган ранее
                GrayLogger::action(
                    'Registration of checks - The check has already been registered',
                    '',
                    ['profile' => Yii::$app->user->id, 'receipt' => $model->id, 'status_check' => $model->status, 'reject_reason' => $model->reject_reason]
                );
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Чек уже зарегистрирован.'];
            }
        }

        if (($maxReceiptPerDay = Param::findOne(['param' => Param::PARAM_MAX_RECEIPTS_PER_DAY])) && !empty($maxReceiptPerDay->value)) {
            $countReceipts = Receipt::find()
                ->andWhere(['profile_id' => $profile->id])
                ->andWhere(['!=', 'status', Receipt::STATUS_REJECTED])
                ->andWhere('created_at BETWEEN :date AND :date2', [
                    ':date' => date('Y-m-d') . ' 00:00:00',
                    ':date2' => date('Y-m-d') . ' 23:59:59',
                ])->count();

            if ($countReceipts >= $maxReceiptPerDay->value) {
                GrayLogger::action(
                    'Registration of checks - The maximum number of checks per day has been reached',
                    '',
                    ['profile' => Yii::$app->user->id, 'countReceipts' => $countReceipts]
                );
                Yii::$app->response->setStatusCode(422);
                return ['userFacingMessage' => 'Можно зарегистрировать не более ' . $maxReceiptPerDay->value
                    . ' (' . \Yii::$app->i18n->format("{count, spellout,%spellout-cardinal-neuter-genitive}", ['count' => $maxReceiptPerDay->value], 'ru_RU')
                    . ') чеков за сутки.'];
            }
        }

        $model->ip = Yii::$app->request->userIP;

        $model->save(false);

        try {
            $model->checkFns();
        } catch (\Exception $e) {
            $model->changeStatus(
                Receipt::STATUS_REJECTED,
                "Чек не прошёл проверку фискальных данных. Обратитесь в службу поддержки."
            );
            Yii::$app->log->logger->log($e->getMessage() . "\n" . $e->getFile() . "\n" . $e->getTraceAsString(), Logger::LEVEL_ERROR, "FNS");
        }

        Yii::$app->response->setStatusCode(200);
        if ($dubl) {
            return [
                'uuid' => $model->fakeId,
                'status' => 'success',
                'result' => [
                    'approved' => 0,
                    'rejectReason' => 'Чек уже зарегистрирован',
                ],
            ];
        }
        if ($model->status == Receipt::STATUS_REJECTED) {
            GrayLogger::action(
                'Registration of checks - The check has already been registered',
                '',
                ['profile' => Yii::$app->user->id, 'receipt' => $model->id, 'status_check' => $model->status, 'reject_reason' => $model->reject_reason]
            );
        } else {
            GrayLogger::action(
                'Registration of checks - The check has been successfully registered.',
                '',
                ['profile' => Yii::$app->user->id, 'receipt' => $model->id, 'status_check' => $model->status, 'reject_reason' => $model->reject_reason]
            );
        }
        return [
            'uuid' => $model->fakeId,
            'status' => 'success',
            'result' => [
                'approved' => NULL,
            ],
        ];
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
