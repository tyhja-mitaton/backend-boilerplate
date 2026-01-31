<?php

namespace app\modules\prizes\controllers;

use app\components\CRUDController;
use app\modules\prizes\models\AddPrizeForm;
use app\modules\prizes\models\Prize;
use app\modules\prizes\models\PrizeCreate;
//use app\modules\prizes\models\PrizeDistribution;
use app\modules\prizes\models\PrizeDistributionFactory;
use app\modules\prizes\models\PrizeIndex;
use app\modules\prizes\models\PrizeSpec;
use app\modules\prizes\models\PrizeUpdate;
use app\modules\receipts\models\Receipt;
use yii\helpers\ArrayHelper;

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
        'Добавить победителя' => '/prizes/manage/add',
        'Список чеков для главного розыгрыша' => '/receipts/main-raffles',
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
        //универсальный вызов розыгрыша
        $strategy = PrizeDistributionFactory::create('campaignConfig.php');
        if (empty($strategy->distributePrizes())) {
            \Yii::$app->session->setFlash('error', 'Произошла ошибка, либо дата распределения призов еще не наступила.');
        }
        return $this->redirect(\Yii::$app->request->referrer);
    }

    public function actionAdd()
    {
        $addPrizeForm = new AddPrizeForm();

        if ($addPrizeForm->load(\Yii::$app->request->post()) && $addPrizeForm->validate()) {
            $addPrizeForm->save();
            return $this->redirect('index');
        }

        return $this->render('add', [
            'addPrizeForm' => $addPrizeForm,
            'prizeList' => PrizeSpec::TYPE_MAP
        ]);
    }
}
