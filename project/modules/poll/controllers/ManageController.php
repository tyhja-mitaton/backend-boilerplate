<?php

namespace app\modules\poll\controllers;

use app\components\CRUDController;
use app\modules\poll\models\PollReport;
use app\modules\poll\models\PollReportIndex;

class ManageController extends CRUDController
{
    public string $model = PollReport::class;
    public string $indexModel = PollReportIndex::class;
    public string $deleteModel = PollReport::class;
    public string $editableModel = PollReport::class;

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

    public array $words = [
        0 => 'Опрос', //Список
        1 => 'опрос', //добавить запись
        2 => 'опрос', //добавление записи
    ];
}