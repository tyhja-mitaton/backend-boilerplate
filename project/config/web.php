<?php

use app\components\graylog\GrayLogger;
use app\components\oauth\MailRu;
use app\components\oauth\VK;
use app\components\oauth\Yandex;
use yii\authclient\Collection;
use app\components\oauth\Google;
use app\modules\users\models\User;
use yii\caching\DbCache;
use yii\gii\generators\crud\Generator;
use yii\debug\Module;
use app\components\DbTarget;
use yii\symfonymailer\Mailer;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'promo-backend',
    'language' => 'ru',
    'name' => 'PromoBackend',
    'defaultRoute' => 'site/index',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'container' => [
        'definitions' => [
            \app\modules\mails\controllers\UnisenderController::class => [
                'on afterAction' => function ($event) {
                    if ($event->action->id === 'webhook') {
                        GrayLogger::apiActionEvent($event);
                    }
                },
            ],
        ],
    ],
    'modules' => require __DIR__ . '/modules.php',
    'components' => array_merge([
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => '8deWEt_bpHthxm6vYN275VET5xJlv_Xk',
        ],
        'cache' => [
            'class' => DbCache::class,
        ],
        'fileCache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => User::class,
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
        ],
        'db' => $db,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => app\components\graylog\GraylogTarget::class,
                    'levels' => ['error', 'warning', 'info'],
                    'source' => getenv('GRAYLOG_SOURCE'),
                    'shouldLogContext' => false,
                    'queue' => 'queue',
                    'transport' => [
                        'class' => app\components\graylog\transport\UdpTransport::class,
                        'host' => getenv('GRAYLOG_HOST'),
                        'port' => getenv('GRAYLOG_PORT'),
                    ],
                    'except' => [
                        'yii\queue\Queue',
                        'yii\db\Command::query',
                        'yii\db\Command::execute',
                        'yii\db\Connection::open',
                        'yii\filters\*',
                        'yii\web\HttpException:401',
                        'yii\web\HttpException:404',
                        'yii\web\Session:*',
                        'api',
                        'action',
                        'yii\web\User::login'
                    ],
                ],
                [
                    'class' => app\components\graylog\GraylogTarget::class,
                    'levels' => ['info'],
                    'categories' => ['api', 'action'],
                    'source' => getenv('GRAYLOG_SOURCE'),
                    'queue' => 'queue',
                    'transport' => [
                        'class' => app\components\graylog\transport\UdpTransport::class,
                        'host' => getenv('GRAYLOG_HOST'),
                        'port' => getenv('GRAYLOG_PORT'),
                    ],
                    'shouldLogContext' => false,
                    'additionalFields' => [
                        'user-ip' => function ($yii) {
                            return ($yii instanceof \yii\console\Application) ? '' : $yii->request->userIP;
                        },
                    ],
                ],
                [
                    'class' => app\components\DbTarget::class,
                    'levels' => ['error', 'warning'],
                    'logTable' => '{{%system_log}}',
                    'except' => [
                        'yii\queue\Queue',
                        'yii\db\Command::query',
                        'yii\db\Command::execute',
                        'yii\db\Connection::open',
                        'yii\filters\*',
                        'yii\web\HttpException:401',
                        'yii\web\HttpException:404',
                        'yii\web\Session:*'
                    ],
                ]
            ],
        ],
        'authClientCollection' => [
            'class' => Collection::class,
            'clients' => [
                'google' => [
                    'class' => Google::class,
                    'clientId' => '204416474276-tllr51u559dndf013iq6jnvdt1nu9p44.apps.googleusercontent.com',
                    'clientSecret' => 'Gb9O5-RBGqCvPXlOJdoTpCxE',
                ],
                'yandex' => [
                    'class' => Yandex::class,
                    'clientId' => 'ad067078eb244c0da8f83d532dfdf14b',
                    'clientSecret' => 'f5a43e6776c64d60962e8ea2b1a00dae',
                ],
                'mailru' => [
                    //https://o2.mail.ru/app/
                    'class' => MailRu::class,
                    'clientId' => 'f3927c2042a54e0380889313a5de8b4c',
                    'clientSecret' => '378928f57dee42b3806ed79fd16e57c2',
                ],
                'vk' => [
                    'class' => VK::class,
                    'clientId' => '7816852',
                    'clientSecret' => '2DRySqndL1nErWuWSCkE',
                    'scope' => 'email',
                ]
            ],
        ],
        'telegramHandler' => [
            'class' => 'app\components\telegram\TelegramHandler',
        ],
    ], require(__DIR__ . '/components.php')),
    'params' => $params,
];

if (YII_ENV_DEV && false) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['*', '127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['*', '127.0.0.1', '::1'],
        'generators' => [ // here
            'crud' => [ // generator name
                'class' => Generator::class, // generator class
                'templates' => [ // setting for our templates
                    'yii2-adminlte3' => '@vendor/hail812/yii2-adminlte3/src/gii/generators/crud/default' // template name => path to template
                ]
            ]
        ]
    ];
}

return $config;
