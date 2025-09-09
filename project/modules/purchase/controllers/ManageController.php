<?php

namespace app\modules\purchase\controllers;

use app\components\CRUDController;
use app\modules\purchase\models\Purchase;
use app\modules\purchase\models\PurchaseCreate;
use app\modules\purchase\models\PurchaseEditable;
use app\modules\purchase\models\PurchaseIndex;
use app\modules\purchase\models\PurchaseUpdate;
use app\modules\purchase\models\UploadPurchasesForm;

/**
 * CRUD actions for Raffle model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Список заказов', //Список
        1 => 'Заказ', //добавить запись
        2 => 'Заказа', //добавление записи
    ];

    public array $topButtons = [
        'Загрузить подтвержденные заказы' => '/purchase/manage/upload-purchases',
    ];

    public string $model = Purchase::class;
    public string $indexModel = PurchaseIndex::class;
    public string $editableModel = PurchaseEditable::class;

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

    public function editable($model): bool
    {
        return true;
    }

    public function viewable($model): bool
    {
        return false;
    }

    public function actionUploadPurchases()
    {
        $form = new UploadPurchasesForm();

        if ($form->load(\Yii::$app->request->post()) && $form->upload()) {
            return $this->redirect(['index']);
        }

        return $this->render('upload-purchases', [
            'model' => $form
        ]);
    }
}
