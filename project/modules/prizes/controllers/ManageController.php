<?php

namespace app\modules\prizes\controllers;

use app\components\CRUDController;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeCreate;
use app\modules\prizes\models\PrizeDistribution;
use app\modules\prizes\models\PrizeIndex;
use app\modules\prizes\models\PrizeUpdate;

/**
 * CRUD actions for Prize model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Призы', //Список
        1 => 'приз', //добавить запись
        2 => 'приза', //добавление записи
    ];

    public array $topButtons = [
        'Запуск розыгрыша' => '/prizes/manage/periodical-distribution',
        'Cписок чеков для главного розыгрыша' => '/receipts/main-raffles',
        'Cписок участников для розыгрыша специального приза' => '/profiles/game',
    ];

    public string $model = Prize::class;
    public string $indexModel = PrizeIndex::class;
    public string $createModel = PrizeCreate::class;
    public string $updateModel = PrizeUpdate::class;
    public string $editableModel = PrizeUpdate::class;
    public string $deleteModel = Prize::class;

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

    public function actionPeriodicalDistribution()
    {
        if (empty(PrizeDistribution::periodicalDistribution())) {
            \Yii::$app->session->setFlash('error', 'Произошла ошибка, либо дата распределения призов еще не наступила.');
        }
        return $this->redirect(\Yii::$app->request->referrer);
    }
}
