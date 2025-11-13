<?php

namespace app\components;

use app\components\graylog\GrayLogger;
use app\extensions\dicr\helper\ArrayHelper;
use app\modules\logs\models\Log;
use app\modules\profiles\models\Profile;
use Yii;
use yii\db\Exception;
use yii\filters\auth\CompositeAuth;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\helpers\Json;
use yii\rest\Controller;
use yii\rest\Serializer;
use yii\web\BadRequestHttpException;
use yii\web\JsonParser;

/**
 * ApiController.
 */
class MainApiController extends Controller
{
    /* @var Log */
    public $log = null;

    public $logExceptActions = [];
    /**
     * @var string[]
     */
    public $serializer = [
        'class' => Serializer::class,
        'collectionEnvelope' => 'items',
    ];

    private static mixed $actionsRequireAuth = [
        'getReceipts',
        'getPrizes',
    ];

    public function init()
    {
        parent::init();

        Yii::$app->set('user', [
            'class' => \yii\web\User::class,
            'identityClass' => \app\modules\profiles\models\Profile::class,
            'enableSession' => false,
            'loginUrl' => null,
        ]);
    }

    /**
     * @throws BadRequestHttpException|Exception
     */
    public function beforeAction($action): bool
    {
        $parent = parent::beforeAction($action);

        if (!ArrayHelper::isIn($action->id, $this->logExceptActions)) {
            $this->log = new Log();
            $this->log->module = $action->controller->module->id;
            $this->log->controller = $action->controller->id;
            $this->log->action = $action->id;
            $this->log->route = $this->route;
            $this->log->ip = Yii::$app->request->getUserIP();
            $this->log->headers = Json::encode(Yii::$app->request->getHeaders()->toArray());
            $this->log->request = Json::encode([
                'post' => Yii::$app->request->post(),
                'get' => Yii::$app->request->get(),
            ]);
            $this->log->save();
        }

        return $parent;
    }

    public function afterAction($action, $result)
    {
        $res = parent::afterAction($action, $result);
        if ($res instanceof \Throwable) {
            return $res;
        }

        $result = is_object($res) ? $res->toArray() : $res;

        if ($this->log && !ArrayHelper::isIn($action->id, $this->logExceptActions)) {
            $this->log->profile_id = Yii::$app->user->id;
            $this->log->response = is_array($result) ? Json::encode($result) : $result;
            $this->log->code = Yii::$app->response->statusCode;
            $this->log->save();
        }
        GrayLogger::api(
            'API action - ' . Yii::$app->request->url,
            '',
            ['response' => $result],
            $action->controller::class . '::' . $action->id
        );

        return $res;
    }

    /**
     * @return array
     */
    public function behaviors(): array
    {
        $request = Yii::$app->getRequest();
        $request->parsers = [
            'application/json' => JsonParser::class,
        ];
        //$request->enableCookieValidation = false;
        $behaviors = parent::behaviors();
        unset($behaviors['authenticator']);

        $behaviors['corsFilter'] = [
            'class' => Cors::class,
        ];

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                [
                    'class' => MyJwtHttpBearerAuth::class,
                    'header' => 'X-Token-Api',
                    'except' => [
                        'login',
                        'refresh-token',
                        'options',
                    ],
                ],
                [
                    'class' => \app\components\ApiAuth::class,
                    //  actions, для которых авторизация является обязательной
                    'required' => self::$actionsRequireAuth,
                ]
            ],
            //'except' => ['options', 'login']
        ];

        /* $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
         $behaviors['rateLimiter']['enableRateLimitHeaders'] = false;*/

        return $behaviors;
    }
}
