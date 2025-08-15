<?php

namespace app\components;

use Yii;

class ApiAuth extends \yii\filters\auth\AuthMethod
{
    /**
     * @var string the HTTP header name
     */
    public $header = 'X-Auth-Token';

    /**
     * Массив actions с обязательной авторизацией, задавать в behaviors
     * */
    public $required = [];

    public function authenticate($user, $request, $response)
    {
        $authHeader = $request->getHeaders()->get($this->header);

        if ( $authHeader !== null ) {
            $identity = $user->loginByAccessToken($authHeader, get_class($this));
            if ( $identity !== null ) {
                return $identity;
            }
        }

        $controller = Yii::$app->controller;
        if ( $controller->id == 'default' ) {
            $action = $controller->action->id;
        } else {
            $action = $controller->id . '/' . $controller->action->id;
        }

        if ( (is_array($this->required) && in_array($action, $this->required)) || $this->required === true ) {
            if ( $authHeader === null ) {
                throw new \yii\web\UnauthorizedHttpException('Отсутствует X-Auth-Token.');
            } else {
                throw new \yii\web\UnauthorizedHttpException('Некорректный X-Auth-Token.');
            }
        }

        return false;
    }
}
