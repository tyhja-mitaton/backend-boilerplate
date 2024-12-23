<?php

namespace app\modules\reports\controllers;

use app\extensions\dicr\helper\ArrayHelper;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportService;
use app\modules\reports\models\ReportsFile;
use Yii;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\ReportsTemplateSearch;
use yii\filters\AccessControl;
use yii\helpers\VarDumper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\ServerErrorHttpException;

/**
 * ReportsTemplateController implements the CRUD actions for ReportsTemplate model.
 */
class ReportsTemplateController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => [
                            'index', 'create', 'update', 'delete', 'view', 'generate', 'check',
                            'download-file', 'generate-file', 'check-file'
                        ],
                        'roles' => ['@'],
                    ],
                ]
            ]
        ];
    }

    /**
     * Lists all ReportsTemplate models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new ReportsTemplateSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single ReportsTemplate model.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $check = !$model->isStatusComplete();
        return $this->render('view', ['model' => $model, 'check' => (int)$check]);
    }

    /**
     * Creates a new ReportsTemplate model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new ReportsTemplate();
        $reportForm = new ReportForm();
        Yii::$app->session->setFlash('error', 'Ошибка сохранения');
        $post = Yii::$app->request->post();
        if ($model->load($post) && $reportForm->load($post) && $model->validate() && $reportForm->validate()) {
            $model->setParamsReport($reportForm->getNotEmptyAttributes());
            if ($model->save()) {
                $this->pushJob($model);
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                throw new ServerErrorHttpException('Error saving model. ' . VarDumper::dumpAsString($model->getErrors()));
            }
        }

        return $this->render('create', [
            'model' => $model,
            'reportForm' => $reportForm
        ]);
    }

    public function actionCheck($id)
    {
        $model = $this->findModel($id);
        Yii::$app->response->format = Response::FORMAT_JSON;
        return ['status' => $model->status, 'message' => $model->getMessageByStatus()];
    }

    /**
     * Updates an existing ReportsTemplate model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $reportForm = new ReportForm();
        $reportForm->setArrayAttributes($model->content);

        $post = Yii::$app->request->post();
        if ($model->load($post) && $reportForm->load($post) && $model->validate() && $reportForm->validate()) {
            $model->setParamsReport($reportForm->getNotEmptyAttributes());
            if ($model->save()) {
                $this->pushJob($model);
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                throw new ServerErrorHttpException('Error saving model. ' . VarDumper::dumpAsString($model->getErrors()));
            }
        }

        return $this->render('update', [
            'model' => $model,
            'reportForm' => $reportForm
        ]);
    }

    /**
     * @param $id
     * @param $rewrite
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\Exception
     */
    public function actionGenerate($id, $rewrite = false)
    {
        $model = $this->findModel($id);
        $model->setWaitingStatus();
        $model->save(false);
        $this->pushJob($model, $rewrite);

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * @param $id
     * @return array
     * @throws NotFoundHttpException
     * @throws ServerErrorHttpException
     * @throws \yii\base\InvalidConfigException
     * @throws \yii\db\Exception
     */
    public function actionGenerateFile($id)
    {
        $model = $this->findModel($id);
        $service = new ReportService();
        if (!$model->isReadyFileFound()) {
            $reportFile = $service->pushFileJob($model->id);
        } else {
            $readyFile = $model->readyFile;
            if (file_exists($readyFile->getFullPathFile()) === false) {
                $readyFile->deleteFile();
                $reportFile = $service->pushFileJob($model->id);
            } else {
                $reportFile = $readyFile;
            }
        }

        Yii::$app->response->format = Response::FORMAT_JSON;
        return ['fileId' => $reportFile->id, 'message' => $reportFile->getMessageByStatus(), 'fileName' => $model->name . '_' . date('Y-m-d_H-i') . '.csv'];
    }

    /**
     * @param $id
     * @return void|\yii\console\Response|Response
     * @throws NotFoundHttpException
     */
    public function actionDownloadFile($id)
    {
        $model = ReportsFile::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Report file not found');
        }
        if ($model->isStatusDone() && !empty($model->file_name)) {
            $filePath = Yii::getAlias('@app') . '/html/uploads/temp/' . $model->file_name . '.csv';
            if (file_exists($filePath)) {
                return Yii::$app->response->sendFile($filePath, $model->template->name . '.csv', ['inline' => false]);
            }
            throw new NotFoundHttpException('File not found');
        }
    }

    /**
     * @param $id
     * @return array
     * @throws NotFoundHttpException
     */
    public function actionCheckFile($id)
    {
        $reportFile = ReportsFile::findOne($id);
        if (!$reportFile) {
            throw new NotFoundHttpException('Report file not found');
        }
        Yii::$app->response->format = Response::FORMAT_JSON;
        return ['status' => $reportFile->status, 'message' => $reportFile->getMessageByStatus()];
    }

    /**
     * Deletes an existing ReportsTemplate model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the ReportsTemplate model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return ReportsTemplate the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    private function findModel($id)
    {
        if (($model = ReportsTemplate::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }


    /**
     * @param ReportsTemplate $model
     * @return void
     * @throws ServerErrorHttpException
     * @throws \DateMalformedStringException
     * @throws \yii\base\InvalidConfigException
     */
    private function pushJob(ReportsTemplate $model, bool $rewrite = false): void
    {
        $service = new ReportService([
            'queue' => $this->module->queue,
            'rewrite' => $rewrite
        ]);
        $service->pushJob($model->id);
    }
}
