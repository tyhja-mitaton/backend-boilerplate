<?php

namespace app\modules\users\controllers;

use app\components\CRUDController;
use app\components\interfaces\ReceiptRegionInterface;
use app\components\Report;
use app\models\SystemParametr;
use app\modules\game\models\Game;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\users\models\User;
use app\modules\users\models\UserCreate;
use app\modules\users\models\UserIndex;
use app\modules\users\models\UserUpdate;
use Exception;
use Yii;
use yii\web\Response;

/**
 * CRUD actions for User model.
 */
class ManageController extends CRUDController
{
    public array $words = [
        0 => 'Пользователи', //Список
        1 => 'пользователя', //добавить запись
        2 => 'пользователя', //добавление записи
    ];

    public string $model = User::class;
    public string $indexModel = UserIndex::class;
    public string $createModel = UserCreate::class;
    public string $updateModel = UserUpdate::class;
    public string $editableModel = UserUpdate::class;
    public string $deleteModel = User::class;

    public function actionRegionReport($id = 0): Response
    {
        $report = new Report();
        $report->generateRegionReport($id);
        return Yii::$app->response->sendFile($report->getFile(), $report->filename . '-' . date('Y-m-d') . '.csv');
    }

    public function actionMainReport($id = 0): Response
    {
        $report = new Report();
        $report->generateMainReport($id);
        return Yii::$app->response->sendFile($report->getFile(), $report->filename . '-' . date('Y-m-d') . '.csv');
    }

    public function actionDownloadReport($reportName = 'main_report'): Response
    {
        $report = new Report();
        $report->filename = $reportName;
        $lastGen = SystemParametr::firstOrCreate(['parametr' => $reportName]);
        return Yii::$app->response->sendFile($report->getFile(), $report->filename . '-' . ($lastGen->value ?? date('Y-m-d')) . '.csv');
    }
}
