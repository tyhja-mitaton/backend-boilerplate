<?php

$redis = require(__DIR__ . '/redis.php');

return [
    'authManager' => [
        'class' => yii\rbac\DbManager::class
    ],
    'fnsClient' => [
        'class' => app\extensions\dicr\fns\openapi\FNSClientProxy::class,
        'masterToken' => '1oBiZNM64Tf8GtgOKTdsGl1gQDVSr20YwutpfUyIbk04jBWO88ip9ZmpwIbL4SO4Y0QjmNVW5a4s7b5MlNHfmbKQHNzyfhI8FztqDSPpdiouIR4OwympQrzydwlQjSUA',
    ],
    'jwt' => [
        'class' => sizeg\jwt\Jwt::class,
        'signer' => sizeg\jwt\JwtSigner::HS256,
        'signerKey' => sizeg\jwt\JwtKey::PLAIN_TEXT,
        'signerKeyContents' => random_bytes(32),
        'signerKeyPassphrase' => 'secret',
        'constraints' => [
            function () {
                // Verifies the claims iat, nbf, and exp, when present (supports leeway configuration)
                return new Lcobucci\JWT\Validation\Constraint\LooseValidAt(
                    Lcobucci\Clock\SystemClock::fromSystemTimezone()
                );
            },
            function () {
                // Verifies if the token was signed with the expected signer and key
                return new Lcobucci\JWT\Validation\Constraint\SignedWith(
                    Yii::$app->jwt->getSigner(),
                    Yii::$app->jwt->getSignerKey()
                );
            },
        ],
    ],
    'queue' => [
        'class' => yii\queue\db\Queue::class,
        'mutex' => yii\mutex\MysqlMutex::class,
        'as log' => yii\queue\LogBehavior::class,
        'channel' => 'common',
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
        'class' => app\components\Dadata::class,
        'token' => getenv('DADATA_TOKEN'),
    ],
    //'redis' => $redis,
];
