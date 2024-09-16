<?php

namespace app\modules\logs\controllers;

use app\components\CRUDController;
use app\modules\logs\models\Log;
use app\modules\logs\models\LogCreate;
use app\modules\logs\models\LogIndex;
use app\modules\logs\models\LogUpdate;

/**
 * CRUD actions for Log model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'API логи', //Список
        1 => 'лог', //добавить запись
        2 => 'лога', //добавление записи
    ];

    public string $model = Log::class;
    public string $indexModel = LogIndex::class;
    public string $createModel = LogCreate::class;
    public string $updateModel = LogUpdate::class;
    public string $editableModel = LogUpdate::class;
    public string $deleteModel = Log::class;

    public function creatable(): bool
    {
        return false;
    }

    public function viewable($model): bool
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

}
