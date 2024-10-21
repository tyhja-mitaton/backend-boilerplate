<?php

namespace app\commands;

use app\components\Report;
use yii\console\Controller;

class ReportController extends Controller
{
    public function actionMainReport()
    {
        $report = new Report();
        $report->generateMainReport();
    }
}
