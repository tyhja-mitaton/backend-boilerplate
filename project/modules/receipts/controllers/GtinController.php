<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\modules\receipts\models\ReceiptGTin;

/**
 * CRUD actions for Receipt_gtin model.
 */
class GtinController extends CRUDController
{
    public array $words = [
        0 => 'Чеки (gtin)', //Список
        1 => 'gtin', //добавить запись
        2 => 'gtin', //добавление записи
    ];

    public string $model = ReceiptGTin::class;
    public string $indexModel = ReceiptGTin::class;
    public string $createModel = ReceiptGTin::class;
    public string $updateModel = ReceiptGTin::class;
    public string $editableModel = ReceiptGTin::class;
    public string $deleteModel = ReceiptGTin::class;

    public function creatable(): bool
    {
        return true;
    }

    public function updatable($model): bool
    {
        return true;
    }

    public function viewable($model): bool
    {
        return true;
    }

    public function deletable($model): bool
    {
        return true;
    }

    public function exportable(): bool
    {
        return true;
    }

    public function editable($model): bool
    {
        return true;
    }
}
