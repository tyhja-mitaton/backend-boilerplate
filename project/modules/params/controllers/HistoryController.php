<?php

namespace app\modules\params\controllers;

use app\components\CRUDController;
use app\modules\params\models\ParamHistory;

/**
 * CRUD actions for Param_history model.
 */
class HistoryController extends CRUDController
{
    public array $words = [
        0 => 'Параметры (История)', //Список
        1 => 'историю', //добавить запись
        2 => 'истории', //добавление записи
    ];

    public string $model = ParamHistory::class;
    public string $indexModel = ParamHistory::class;
    public string $createModel = ParamHistory::class;
    public string $updateModel = ParamHistory::class;
    public string $editableModel = ParamHistory::class;
    public string $deleteModel = ParamHistory::class;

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
