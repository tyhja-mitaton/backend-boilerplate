<?php

namespace app\modules\files\controllers;

use app\components\CRUDController;
use app\modules\files\models\FileHistory;

/**
 * CRUD actions for File_history model.
 */
class HistoryController extends CRUDController
{
    public array $words = [
        0 => 'Файлы (История)', //Список
        1 => 'историю', //добавить запись
        2 => 'истории', //добавление записи
    ];

    public string $model = FileHistory::class;
    public string $indexModel = FileHistory::class;
    public string $createModel = FileHistory::class;
    public string $updateModel = FileHistory::class;
    public string $editableModel = FileHistory::class;
    public string $deleteModel = FileHistory::class;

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
