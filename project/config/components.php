<?php

return [
    'authManager' => [
        'class' => yii\rbac\DbManager::class
    ],
    'fnsClient' => [
        'class' => app\extensions\dicr\fns\openapi\FNSClientProxy::class,
        'masterToken' => getenv('FNS_MASTER_TOKEN')
    ],
    'jwt' => [
        'class' => sizeg\jwt\Jwt::class,
        'signer' => sizeg\jwt\JwtSigner::HS256,
        'signerKey' => sizeg\jwt\JwtKey::PLAIN_TEXT,
        'signerKeyContents' => getenv('JWT_KEY_CONTENTS'),
        'signerKeyPassphrase' => getenv('JWT_KEY_PASSPHRASE'),
        'constraints' => [
            function () {
                return new \Lcobucci\JWT\Validation\Constraint\LooseValidAt(
                    \Lcobucci\Clock\SystemClock::fromSystemTimezone()
                );
            },
            function () {
                return new \Lcobucci\JWT\Validation\Constraint\SignedWith(
                    Yii::$app->jwt->getSigner(),
                    Yii::$app->jwt->getSignerKey()
                );
            },
            function () {
                $jwtParams = Yii::$app->params['jwt'];
                return new \Lcobucci\JWT\Validation\Constraint\IssuedBy($jwtParams['issuer']);
            },
            function () {
                $jwtParams = Yii::$app->params['jwt'];
                return new \Lcobucci\JWT\Validation\Constraint\PermittedFor($jwtParams['audience']);
            },
            function () {
                $jwtParams = Yii::$app->params['jwt'];
                return new \Lcobucci\JWT\Validation\Constraint\IdentifiedBy($jwtParams['id']);
            },
        ],
    ],
    'queue' => [
        'class' => yii\queue\db\Queue::class,
        'mutex' => yii\mutex\MysqlMutex::class,
        'as log' => yii\queue\LogBehavior::class,
        'channel' => 'common',
        'ttr' => 1800,
        'attempts' => 3,
        'as error' => [
            'class' => app\components\queue\ErrorBehavior::class,
        ],
    ],
    'logQueue' => [
        'class' => yii\queue\db\Queue::class,
        'mutex' => yii\mutex\MysqlMutex::class,
        'as log' => yii\queue\LogBehavior::class,
        'channel' => 'graylog',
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
    's3' => [
        'class' => 'app\components\S3Storage',
        'bucket' => getenv('S3_BUCKET'),
        'endpoint' => getenv('S3_ENDPOINT'),
        'key' => getenv('S3_KEY'),
        'secret' => getenv('S3_SECRET'),
        'folder' => getenv('S3_FOLDER'),
    ],
    'mutex' => [
        'class' => 'yii\mutex\MysqlMutex',
    ],
];
