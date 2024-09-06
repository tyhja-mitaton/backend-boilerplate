<?php

namespace app\modules\profiles\controllers;

use app\components\CRUDController;
use app\modules\profiles\models\ProfileYaVisit;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;

/**
 * CRUD actions for Receipt_product model.
 */
class VisitController extends CRUDController
{
    public array $words = [
        0 => 'Участники (Визиты)', //Список
        1 => 'визит', //добавить запись
        2 => 'визита', //добавление записи
    ];

    public string $model = ProfileYaVisit::class;
    public string $indexModel = ProfileYaVisit::class;
    public string $createModel = ProfileYaVisit::class;
    public string $updateModel = ProfileYaVisit::class;
    public string $editableModel = ProfileYaVisit::class;
    public string $deleteModel = ProfileYaVisit::class;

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
