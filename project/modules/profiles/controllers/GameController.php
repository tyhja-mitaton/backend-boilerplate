<?php

namespace app\modules\profiles\controllers;

use app\components\CRUDController;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileGame;

/**
 * CRUD actions for Profile model.
 */
class GameController extends CRUDController
{
    public array $words = [
        0 => 'Профили участвующие в розыгрыше специального приза',
    ];

    public array $topButtons = [
        'Призы' => '/prizes/manage',
    ];

    public string $model = Profile::class;
    public string $indexModel = ProfileGame::class;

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
