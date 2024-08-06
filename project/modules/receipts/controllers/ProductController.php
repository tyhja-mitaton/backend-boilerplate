<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;

/**
 * CRUD actions for Receipt_product model.
 */
class ProductController extends CRUDController
{
    public array $words = [
        0 => 'Чеки (Продукты)', //Список
        1 => 'продукт', //добавить запись
        2 => 'продукта', //добавление записи
    ];

    public string $model = ReceiptProduct::class;
    public string $indexModel = ReceiptProduct::class;
    public string $createModel = ReceiptProduct::class;
    public string $updateModel = ReceiptProduct::class;
    public string $editableModel = ReceiptProduct::class;
    public string $deleteModel = ReceiptProduct::class;

    public function updatable($model): bool
    {
        return false;
    }

    public function creatable(): bool
    {
        return false;
    }

    public function deletable($model): bool
    {
        return false;
    }

}
