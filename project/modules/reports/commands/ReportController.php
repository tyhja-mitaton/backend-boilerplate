<?php

namespace app\modules\reports\commands;

use app\modules\reports\models\ReportService;
use app\modules\reports\models\ReportsTemplate;
use yii\console\ExitCode;

class ReportController extends \yii\console\Controller
{


    /**
     *  Auto update reports
     */
    public function actionUpdate()
    {
        foreach (ReportsTemplate::findAll(['auto_updated' => true]) as $template) {
            $service = new ReportService();
            $service->generateReport($template->id);
        }

        return ExitCode::OK;
    }
}