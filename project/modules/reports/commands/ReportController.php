<?php

namespace app\modules\reports\commands;

use app\modules\reports\models\ReportService;

class ReportController extends \yii\console\Controller
{

    public function actionIndex()
    {
        $service = new ReportService();
        //$service->generateReport(1, '2024-10-01 00:00:00', '2024-10-31 23:59:59');
        $result = $service->getArrayRows(1);
        print_r($result); exit;
        return \yii\console\ExitCode::OK;
    }
}