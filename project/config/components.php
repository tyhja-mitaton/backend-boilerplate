<?php

use app\extensions\dicr\fns\openapi\FNSClientProxy;
use app\components\Dadata;
use app\components\extensions\Image;
use app\extensions\dicr\fns\openapi\FNSClient;
use Lcobucci\Clock\SystemClock;
use Lcobucci\JWT\Validation\Constraint\LooseValidAt;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use sizeg\jwt\Jwt;
use sizeg\jwt\JwtKey;
use sizeg\jwt\JwtSigner;
use yii\mutex\MysqlMutex;
use yii\queue\db\Queue;
use yii\queue\LogBehavior;
use yii\rbac\DbManager;

return [
    'as corsFilter' => [
        'class' => \yii\filters\Cors::class,
        'cors' => [
            'Origin' => ['https://delicados-promo.ru', 'https://api.delicados-promo.ru'], //TODO вынести в .env
            'Access-Control-Request-Origin' => ['https://delicados-promo.ru', 'https://api.delicados-promo.ru'],
            'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
            'Access-Control-Request-Headers' => ['*'],
            'Access-Control-Allow-Credentials' => true,
            'Access-Control-Max-Age' => 86400,
            'Access-Control-Expose-Headers' => []
        ],
    ],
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
        'class' => Queue::class,
        'db' => 'db', // DB connection component or its config
        'tableName' => '{{%queue}}', // Table name
        'channel' => 'yii', // Queue channel key
        'as log' => LogBehavior::class,
        'mutex' => MysqlMutex::class, // Mutex used to sync queries,
        'ttr' => (60 * 60) * 3, // Максимальное время выполнения задания 3 часа
        'attempts' => 3, // Максимальное кол-во попыток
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
];
