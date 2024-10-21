<?php

use app\extensions\dicr\fns\openapi\FNSClientProxy;
use app\components\Dadata;
use Lcobucci\Clock\SystemClock;
use Lcobucci\JWT\Validation\Constraint\LooseValidAt;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use sizeg\jwt\Jwt;
use sizeg\jwt\JwtKey;
use sizeg\jwt\JwtSigner;
use yii\rbac\DbManager;

$redis = require(__DIR__ . '/redis.php');

return [
    'authManager' => [
        'class' => DbManager::class
    ],
    'fnsClient' => [
        'class' => FNSClientProxy::class,
        'masterToken' => '1oBiZNM64Tf8GtgOKTdsGl1gQDVSr20YwutpfUyIbk04jBWO88ip9ZmpwIbL4SO4Y0QjmNVW5a4s7b5MlNHfmbKQHNzyfhI8FztqDSPpdiouIR4OwympQrzydwlQjSUA',
    ],
    'jwt' => [
        'class' => Jwt::class,
        'signer' => JwtSigner::HS256,
        'signerKey' => JwtKey::PLAIN_TEXT,
        'signerKeyContents' => random_bytes(32),
        'signerKeyPassphrase' => 'secret',
        'constraints' => [
            function () {
                // Verifies the claims iat, nbf, and exp, when present (supports leeway configuration)
                return new LooseValidAt(
                    SystemClock::fromSystemTimezone()
                );
            },
            function () {
                // Verifies if the token was signed with the expected signer and key
                return new SignedWith(
                    Yii::$app->jwt->getSigner(),
                    Yii::$app->jwt->getSignerKey()
                );
            },
        ],
    ],
    'queue' => [
        'class' => yii\queue\redis\Queue::class,
        'as log' => yii\queue\LogBehavior::class,
        'ttr' => 120,
        'attempts' => 3,
        'as error' => [
            'class' => app\components\queue\ErrorBehavior::class,
        ],
    ],
    'urlManager' => [
        'enablePrettyUrl' => true,
        'enableStrictParsing' => true,
        'showScriptName' => false,
        'rules' => require(__DIR__ . '/url-rules.php'),
    ],
    'dadata' => [
        'class' => Dadata::class,
        'token' => getenv('DADATA_TOKEN'),
    ],
    'redis' => $redis,
];
