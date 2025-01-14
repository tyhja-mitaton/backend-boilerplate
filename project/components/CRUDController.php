<?php

namespace app\components;

use Yii;
use yii\db\StaleObjectException;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * CRUDController implements the CRUD actions for model.
 */
class CRUDController extends Controller
{
    public array $words = [
        0 => 'Записи', //Список
        1 => 'запись', //добавить запись
        2 => 'записи', //добавление записи
    ];

    public array $topButtons = [];

    public string $model;
    public string $indexModel;
    public string $createModel;
    public string $updateModel;
    public string $editableModel;
    public string $deleteModel;

    /**
     * @inheritDoc
     */
    public function behaviors(): array
    {
        if (Yii::$app->request->get('iframe') === 'yes') {
            $this->layout = '//main-iframe';
        }
        return array_merge(
            parent::behaviors(),
            [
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
                            'roles' => ['@'],
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * @return bool
     */
    public function creatable(): bool
    {
        return true;
    }

    /**
     * @return bool
     */
    public function exportable(): bool
    {
        return true;
    }

    /**
     * @param $model
     * @return bool
     */
    public function deletable($model): bool
    {
        return true;
    }

    /**
     * @param $model
     * @return bool
     */
    public function updatable($model): bool
    {
        return true;
    }

    /**
     * @param $model
     * @return bool
     */
    public function editable($model): bool
    {
        return true;
    }

    /**
     * @param $model
     * @return bool
     */
    public function viewable($model): bool
    {
        return true;
    }

    public function viewButtonsConfig($model): array
    {
        return [
            'update' => [
                'label' => 'Изменить',
                'url' => ['update', 'id' => $model->id],
                'visible' => $this->updatable($model),
                'options' => ['class' => 'btn btn-primary'],
                'roles' => [],
            ],
            'delete' => [
                'label' => 'Удалить',
                'url' => ['delete', 'id' => $model->id],
                'visible' => $this->deletable($model),
                'options' => ['class' => 'btn btn-danger', 'data' => [
                    'confirm' => 'Вы действительно хотите удалить запись?',
                    'method' => 'post',
                ]],
                'roles' => ['superadmin'],
            ],
        ];
    }

    /**
     * Lists all models.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        /* @var $indexModel ActiveRecord */
        $indexModel = new $this->indexModel();
        if ($indexModel->indexScenario) {
            $indexModel->setScenario($indexModel->indexScenario);
        }
        //vd($this->request->queryParams);
        $dataProvider = $indexModel->search($this->request->queryParams);

        return $this->render('@app/views/crud/index', [
            'type' => 'table',
            'controller' => $this,
            'creatable' => $this->creatable(),
            'exportable' => $this->exportable(),
            'model' => $indexModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionAddSearchRow(int $id): string
    {
        $model = $this->model;
        return $this->renderAjax('@app/views/crud/_searchRow', [
            'model' => (new $model),
            'i' => $id,
            'aSearch' => [],
        ]);
    }

    /**
     * Displays a single model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException
     */
    public function actionView(int $id): string
    {
        $model = $this->findModel($id, $this->model);
        if (!$this->viewable($model)) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        return $this->render('@app/views/crud/view', [
            'model' => $model,
            'controller' => $this,
        ]);
    }

    /**
     * Displays a single model.
     * @param string $field
     * @return array
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionEditable(string $field): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $post = Yii::$app->request->post();
        $model = $this->findModel($post['pk'], $this->editableModel);
        if ($model->editableScenario) {
            $model->setScenario($model->editableScenario);
        }
        if (!$this->editable($model)) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        $model->edit($field, $post['value']);
        return [];
    }

    /**
     * Creates a new model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|Response
     * @throws ForbiddenHttpException
     */
    public function actionCreate(): Response|string
    {
        if (!$this->creatable()) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        /* @var $model ActiveRecord */
        $model = new $this->createModel();
        if ($model->createScenario) {
            $model->setScenario($model->createScenario);
        }
        $model->load($this->request->get(), '');
        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->getSession()->setFlash('success', 'Запись успешно добавлено!');
                if ($model->onCreateSuccess && $result = call_user_func($model->onCreateSuccess, $this) !== false) {
                    return $result;
                }
                if (Yii::$app->request->get('iframe') === 'yes'){
                    return $this->render('@app/views/crud/_empty');
                }
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('@app/views/crud/create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|Response
     * @throws NotFoundHttpException if the model cannot be found
     * @throws ForbiddenHttpException
     */
    public function actionUpdate(int $id): Response|string
    {
        $model = $this->findModel($id, $this->updateModel);
        if ($model->updateScenario) {
            $model->setScenario($model->updateScenario);
        }
        if (!$this->updatable($model)) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->getSession()->setFlash('success', 'Запись успешно изменён!');
            if ($model->onUpdateSuccess && $result = call_user_func($model->onUpdateSuccess, $this) !== false) {
                return $result;
            }
            if (Yii::$app->request->get('iframe') === 'yes'){
                return $this->render('@app/views/crud/_empty');
            }
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('@app/views/crud/update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return Response
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionDelete(int $id): Response
    {
        $model = $this->findModel($id, $this->deleteModel);
        if (!$this->deletable($id)) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        try {
            $model->delete();
        } catch (StaleObjectException|NotFoundHttpException|\Throwable $e) {

        }
        return $this->redirect(Yii::$app->request->referrer);
    }

    /**
     * Finds the model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @param string $model
     * @return ActiveRecord the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function findModel(int $id, string $model): ActiveRecord
    {
        /* @var $model ActiveRecord */
        if (($model = $model::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function actionExportAjaxPrepare(): Response
    {
        if (!$this->exportable()) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        $modelName = $this->indexModel;
        $result = $modelName::exportAjax();
        Yii::$app->getSession()->setFlash('export', $result + ['url' => 'export-ajax-process']);
        return $this->redirect(Yii::$app->request->referrer);
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function actionExportAjaxProcess()
    {
        if (!$this->exportable()) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        $modelName = $this->indexModel;
        $r = Yii::$app->request;
        $result = $modelName::exportAjax([
            'offset' => $r->post('offset'),
            'query' => $r->post('query'),
            'count' => $r->post('count'),
            'filename' => $r->post('filename'),
        ]);
        Yii::$app->response->format = Response::FORMAT_JSON;
        return $result;
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function actionExportAjaxEnd($filename): Response|\yii\console\Response
    {
        if (!$this->exportable()) {
            throw new ForbiddenHttpException('Доступ запрещен.');
        }
        return Yii::$app->response->sendFile(Yii::getAlias('@app') . '/html/uploads/temp/' . $filename . '.csv');
    }

}
