<?php

namespace app\components\oauth;

use Yii;

class Google extends \yii\authclient\clients\Google
{
    public function getReturnUrl()
    {
        $params = Yii::$app->getRequest()->getQueryParams();
        $params = array_intersect_key($params, array_flip($this->parametersToKeepInReturnUrl));

        $params[0] = Yii::$app->controller->getRoute();

        return Yii::$app->getUrlManager()->createAbsoluteUrl($params, 'https');
    }
}