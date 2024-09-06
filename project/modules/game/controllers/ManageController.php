<?php

namespace app\modules\game\controllers;

use app\components\CRUDController;
use app\modules\game\models\Game;
use app\modules\game\models\GameCreate;
use app\modules\game\models\GameEditable;
use app\modules\game\models\GameIndex;
use app\modules\game\models\GameUpdate;

/**
 * CRUD actions for Raffle model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Ответы', //Список
        1 => 'Ответ', //добавить запись
        2 => 'Ответа', //добавление записи
    ];

    public string $model = Game::class;
    public string $indexModel = GameIndex::class;

    public function creatable(): bool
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

    public function editable($model): bool
    {
        return false;
    }

    public function viewable($model): bool
    {
        return false;
    }
}
