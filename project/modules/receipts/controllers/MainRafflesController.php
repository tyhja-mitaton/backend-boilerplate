<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptCreate;
use app\modules\receipts\models\ReceiptEditable;
use app\modules\receipts\models\ReceiptMainRafflesIndex;
use app\modules\receipts\models\ReceiptUpdate;

/**
 * CRUD actions for Receipt model.
 */
class MainRafflesController extends CRUDController
{
    public array $words = [
        0 => 'Чеки участвующие в главном розыгрыше', //Список
    ];

    public array $topButtons = [
        'Призы' => '/prizes/manage',
    ];

    public string $model = Receipt::class;
    public string $indexModel = ReceiptMainRafflesIndex::class;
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
}
