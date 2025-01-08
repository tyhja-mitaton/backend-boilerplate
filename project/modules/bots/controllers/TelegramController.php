<?php

namespace app\modules\bots\controllers;

use app\components\DeveloperTG;
use app\components\helpers\MyHelper;
use app\components\MainApiController;
use app\modules\receipts\models\api\WidgetReceipt;
use Longman\TelegramBot\Exception\TelegramException;
use Throwable;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\Exception;
use yii\filters\AccessControl;
use yii\web\Response;

/**
 * CRUD actions for Bot model.
 */
class TelegramController extends MainApiController
{
    public $logExceptActions = ['index'];

    public $layout = '@app/modules/bots/views/layouts/telegram';

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['optional'] = ['index', 'mini-app', 'mini-app-request', 'add-receipt'];
        return array_merge($behaviors, [
            'access' => [
                'class' => AccessControl::class,
                'rules' => array_merge([
                    [
                        'allow' => true,
                        'actions' => ['index', 'mini-app', 'mini-app-request', 'add-receipt'],
                        'roles' => ['?', '@'],
                    ],
                ])
            ],
            'corsFilter' => [
                'class' => \yii\filters\Cors::class,
                'cors' => [
                    'Origin' => ['*'],
                    'Access-Control-Allow-Origin' => ['*'],
                    'Access-Control-Request-Method' => ['GET', 'POST'],
                    'Access-Control-Allow-Credentials' => false,
                    'Access-Control-Max-Age' => 3600,
                ],
            ],
        ]);
    }

    /**
     * @throws TelegramException
     * @throws InvalidConfigException
     * @throws Exception|Throwable
     */
    public function actionIndex()
    {
        $data = Yii::$app->request->getBodyParams();

        return Yii::$app->telegramHandler->process($data);
    }

    /**
     * @throws Exception
     */
    public function actionMiniAppRequest()
    {
        $posts = Yii::$app->request->post();

        return Yii::$app->telegramHandler->processMiniApp($posts);
    }

    public function actionMiniApp(): string
    {
        Yii::$app->response->format = Response::FORMAT_HTML;
        return $this->render('mini-app', ['userId' => Yii::$app->request->get('id')]);
    }

    public function actionAddReceipt()
    {
        try {
            return WidgetReceipt::saveModel(false);
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'result' => [
                    'messages' => $e->getMessage(),
                ],
            ];
        }
    }

}
