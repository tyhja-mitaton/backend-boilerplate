<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\modules\receipts\models\ReceiptHistory;

/**
 * CRUD actions for Receipt_history model.
 */
class HistoryController extends CRUDController
{
    public array $words = [
        0 => 'Чеки (История)', //Список
        1 => 'историю', //добавить запись
        2 => 'истории', //добавление записи
    ];

    public string $model = ReceiptHistory::class;
    public string $indexModel = ReceiptHistory::class;
    public string $createModel = ReceiptHistory::class;
    public string $updateModel = ReceiptHistory::class;
    public string $editableModel = ReceiptHistory::class;
    public string $deleteModel = ReceiptHistory::class;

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
