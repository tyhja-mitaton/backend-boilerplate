<?php

namespace app\modules\profiles\controllers;

use app\components\CRUDController;
use app\modules\profiles\models\Profile;
use app\modules\profiles\models\ProfileCreate;
use app\modules\profiles\models\ProfileIndex;
use app\modules\profiles\models\ProfileUpdate;

/**
 * CRUD actions for Profile model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Участники', //Список
        1 => 'участника', //добавить запись
        2 => 'участника', //добавление записи
    ];

    public array $topButtons = [
        'Визиты' => '/profiles/visit',
    ];

    public string $model = Profile::class;
    public string $indexModel = ProfileIndex::class;
    public string $createModel = ProfileCreate::class;
    public string $updateModel = ProfileUpdate::class;
    public string $editableModel = ProfileUpdate::class;
    public string $deleteModel = Profile::class;

    public function deletable($model): bool
    {
        return false;
    }
}
