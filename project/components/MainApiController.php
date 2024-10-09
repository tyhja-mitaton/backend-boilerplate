<?php

namespace app\components;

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
        if ($this->log && !ArrayHelper::isIn($action->id, $this->logExceptActions)) {
            $this->log->profile_id = Yii::$app->user->id;
            $result = is_object($res) ? $res->toArray() : $res;
            $this->log->response = is_array($result) ? Json::encode($result) : $result;
            $this->log->code = Yii::$app->response->statusCode;
            $this->log->save();
        }
        return $res;
    }

    /**
     * @return array
     */
    public function behaviors(): array
    {
        Yii::$app->user->identityClass = Profile::class;
        $request = Yii::$app->getRequest();
        $request->parsers = [
            'application/json' => JsonParser::class,
        ];
        $request->enableCookieValidation = false;
        $behaviors = parent::behaviors();
        unset($behaviors['authenticator']);

        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['https://delicados-promo.ru', 'https://api.delicados-promo.ru'], //TODO вынести в .env
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
                'Access-Control-Max-Age' => 86400,
                'Access-Control-Expose-Headers' => [],
            ]
        ];

        $behaviors['authenticator'] = [
            'class' => CompositeAuth::class,
            'authMethods' => [
                HttpBearerAuth::class
            ],
            //'except' => ['options', 'login']
        ];

        /* $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
         $behaviors['rateLimiter']['enableRateLimitHeaders'] = false;*/

        return $behaviors;
    }
}
