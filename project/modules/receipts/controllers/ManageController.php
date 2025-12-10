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
use yii\db\Query;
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
        'GTIN' => '/receipts/gtin',
        'Продукты' => '/receipts/product',
        'История' => '/receipts/history',
        'Проверить чеки "На проверке"' => '/receipts/manage/fns-check-receipts',
        'Отчёт по чекам' => '/receipts/report',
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
            $model->checkFns();
        }
        return $this->redirect(Yii::$app->request->referrer);
    }

    /**
     * @return Response
     */
    public  function actionFnsCheckReceipts()
    {
        foreach (Receipt::find()->where(['status' => Receipt::STATUS_CHEKING])->all() as $receipt) {
            $receipt->checkFns();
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

    public function actionReceiptList($q = null, $id = null)
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => ['id' => '', 'text' => '']];
        if (!is_null($q)) {
            $query = new Query;
            $query->select('r.id AS receipt_id, p.email AS email')
                ->from('receipt r')
                ->leftJoin('profile p', 'p.id = r.profile_id')
                ->where(['r.status' => Receipt::STATUS_APPROVED])
                ->andWhere('email LIKE "%' . $q . '%" OR telegram_id LIKE "%' . $q . '%" OR r.id LIKE "%' . $q . '%"')
                ->limit(100);
            $command = $query->createCommand();
            $data = $command->queryAll();
            $out['results'] = \yii\helpers\ArrayHelper::getColumn($data, function ($item) {
                return ['id' => $item['receipt_id'], 'text' => 'Чек ID:' . $item['receipt_id'] . ', от ' . $item['email']];
            });
        } elseif ($id > 0) {
            $receipt = Receipt::findOne($id);
            $email = $receipt->profile->email;
            $out['results'] = ['id' => $id, 'text' => 'Чек ID:' . $id . ', от ' . $email];
        }
        return $out;
    }
}
