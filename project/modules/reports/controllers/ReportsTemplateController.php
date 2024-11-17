<?php

namespace app\modules\reports\controllers;

use app\modules\game\models\Game;
use app\modules\prizes\models\Prize;
use app\modules\profiles\models\Profile;
use app\modules\reports\models\ReportForm;
use app\modules\reports\models\ReportService;
use Yii;
use app\modules\reports\models\ReportsTemplate;
use app\modules\reports\models\ReportsTemplateSearch;
use yii\helpers\Json;
use yii\helpers\VarDumper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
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
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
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
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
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
        $reportForm = new ReportForm($model->content);

        $post = Yii::$app->request->post();
        if ($model->load($post) && $reportForm->load($post) && $model->validate() && $reportForm->validate()) {
            $model->setParamsReport($reportForm->getNotEmptyAttributes());
            if ($model->save()) {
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

    public function actionGenerate($id, $rewrite = false)
    {
        $model = $this->findModel($id);
        $service = new ReportService([
            'queue' => $this->module->queue,
            'rewrite' => $rewrite
        ]);
        $service->pushJob($model->id);

        $dataProvider = $model->getDataProviderReport();

        return $this->render('generate', ['model' => $model]);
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
    protected function findModel($id)
    {
        if (($model = ReportsTemplate::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
