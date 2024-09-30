<?php

namespace app\modules\params\controllers;

use app\components\CRUDController;
use app\components\interfaces\ReceiptRegionInterface;
use app\models\SystemParametr;
use app\modules\params\models\ParamIndex;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\params\models\Param;
use Yii;
use yii\web\Response;

/**
 * CRUD actions for Param model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Параметры', //Список
        1 => 'параметр', //добавить запись
        2 => 'параметра', //добавление записи
    ];

    public array $topButtons = [
        'История' => '/params/history',
    ];

    public string $model = Param::class;
    public string $indexModel = ParamIndex::class;
    public string $createModel = Param::class;
    public string $updateModel = Param::class;
    public string $editableModel = Param::class;
    public string $deleteModel = Param::class;

    public function deletable($model): bool
    {
        return false;
    }
}
