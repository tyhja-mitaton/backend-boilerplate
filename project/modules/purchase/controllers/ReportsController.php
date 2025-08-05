<?php

namespace app\modules\purchase\controllers;

use app\modules\purchase\jobs\QuestReportJob;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * ReportsTemplateController implements the CRUD actions for ReportsTemplate model.
 */
class ReportsController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => [
                            'index', 'generate-report'
                        ],
                        'roles' => ['@'],
                    ],
                ]
            ]
        ];
    }

    /**
     * All reports
     * @return mixed
     */
    public function actionIndex()
    {
        $dir = Yii::$app->basePath . '/html/uploads/quest_reports/';
        @mkdir($dir);
        $files = scandir($dir);
        $except = ['.', '..', '.gitignore'];
        $files = array_diff($files, $except);
        return $this->render('index', [
            'dir' => $dir,
            'files' => $files
        ]);
    }

    public function actionGenerateReport()
    {
        \Yii::$app->queue->push(new QuestReportJob());
        $this->redirect(Yii::$app->request->referrer);
    }
}
