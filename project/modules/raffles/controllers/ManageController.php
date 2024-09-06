<?php

namespace app\modules\raffles\controllers;

use app\components\CRUDController;
use app\modules\raffles\models\Raffle;
use app\modules\raffles\models\RaffleCreate;
use app\modules\raffles\models\RaffleIndex;
use app\modules\raffles\models\RaffleUpdate;

/**
 * CRUD actions for Raffle model.
 */
class ManageController extends CRUDController
{
    public array $topButtons = [
        'Перевод гаратированных призов' => '/raffles/payout'
    ];

    public array $words = [
        0 => 'Призы', //Список
        1 => 'приз', //добавить запись
        2 => 'приза', //добавление записи
    ];

    public string $model = Raffle::class;
    public string $indexModel = RaffleIndex::class;
    public string $createModel = RaffleCreate::class;
    public string $updateModel = RaffleUpdate::class;
    public string $editableModel = RaffleUpdate::class;
    public string $deleteModel = Raffle::class;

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

}
