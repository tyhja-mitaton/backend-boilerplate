<?php

namespace app\modules\receipts\controllers;

use app\components\CRUDController;
use app\modules\receipts\models\ReceiptTin;

/**
 * CRUD actions for Receipt_tin model.
 */
class TinController extends CRUDController
{
    public array $words = [
        0 => 'Чеки (ИНН)', //Список
        1 => 'инн', //добавить запись
        2 => 'инн', //добавление записи
    ];

    public string $model = ReceiptTin::class;
    public string $indexModel = ReceiptTin::class;
    public string $createModel = ReceiptTin::class;
    public string $updateModel = ReceiptTin::class;
    public string $editableModel = ReceiptTin::class;
    public string $deleteModel = ReceiptTin::class;

}
