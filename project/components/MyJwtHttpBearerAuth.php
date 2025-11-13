<?php

namespace app\components;

use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use sizeg\jwt\JwtHttpBearerAuth;
use yii\web\UnauthorizedHttpException;

class MyJwtHttpBearerAuth extends JwtHttpBearerAuth
{
    public function authenticate($user, $request, $response)
    {
        try {
            return parent::authenticate($user, $request, $response);
        } catch (RequiredConstraintsViolated $e) {
            throw new UnauthorizedHttpException('Access token expired or invalid.');
        }
    }

}

