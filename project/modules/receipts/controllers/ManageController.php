<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\receipts\models\fns\ReceiptMain;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptCreate;
use app\modules\receipts\models\ReceiptEditable;
use app\modules\receipts\models\ReceiptIndex;
use app\modules\receipts\models\ReceiptUpdate;
use GuzzleHttp\Exception\GuzzleException;
use Yii;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * CRUD actions for Receipt model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Чеки', //Список
        1 => 'чек', //добавить запись
        2 => 'чека', //добавление записи
    ];

    public array $topButtons = [
        'ИНН' => '/receipts/tin',
        'Паттерны' => '/receipts/pattern',
        'Продукты' => '/receipts/product',
        'История' => '/receipts/history',
    ];

    public string $model = Receipt::class;
    public string $indexModel = ReceiptIndex::class;
    public string $createModel = ReceiptCreate::class;
    public string $updateModel = ReceiptUpdate::class;
    public string $editableModel = ReceiptEditable::class;
    public string $deleteModel = Receipt::class;

    public function creatable(): bool
    {
        return false;
    }

    public function updatable($model): bool
    {
        return false;
    }

    public function viewable($model): bool
    {
        return true;
    }

    public function deletable($model): bool
    {
        return false;
    }

    /**
     * @throws InvalidConfigException
     * @throws Exception
     * @throws GuzzleException
     * @throws NotFoundHttpException
     */
    public function actionFns($id): Response
    {
        /* @var $model Receipt */
        $model = $this->findModel($id, Receipt::class);
        if ($model->status != Receipt::STATUS_APPROVED) {
            if ($model->fns_type == Receipt::FNS_TYPE_NONE) {
                $model->fixFnsType();
            }
            $className = Receipt::FNS_TYPE_CLASSES[$model->fns_type];
            /* @var $receipt ReceiptMain */
            $receipt = $className::findOne($model->id);
            $receipt->check();
        }
        return $this->redirect(Yii::$app->request->referrer);
    }

    /**
     * @throws Exception
     * @throws NotFoundHttpException
     */
    public function actionQr($id): string
    {
        Yii::$app->response->format = Response::FORMAT_HTML;
        $this->layout = 'main-empty';
        /* @var $model Receipt */
        $model = $this->findModel($id, ReceiptIndex::class);
        if ($result = Receipt::getFnsResult($model)){
            if (ArrayHelper::keyExists('data', $result) && is_array($result['data']) && ArrayHelper::keyExists('json', $result['data'])){
                $result = $result['data']['json'];
            }
            return $this->render('qr', ['model' => $model, 'result' => $result]);
        }
        return 'Нет ответа от ФНС';
    }
}
