<?php

use app\commands\LogController;
use yii\caching\DbCache;
use yii\gii\Module;
use yii\console\controllers\MigrateController;
use app\components\DbTarget;
use yii\helpers\ArrayHelper;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$modules = require __DIR__ . '/modules.php';

$bootstrapModules = [];
$migrations = [];
foreach ($modules as $module => $moduleData) {
    $migrations[] = "@app/modules/{$module}/migrations";
    if (ArrayHelper::keyExists('console', $moduleData) && $moduleData['console']) {
        $bootstrapModules[] = $module;
    }
}
$config = [
    'id' => 'promo-backend',
    'basePath' => dirname(__DIR__),
    'bootstrap' => array_merge(['log', 'queue'], $bootstrapModules),
    'controllerNamespace' => 'app\commands',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
        '@tests' => '@app/tests',
    ],
    'modules' => $modules,
    'components' => array_merge([
        'cache' => [
            'class' => DbCache::class,
        ],
        'log' => [
            'targets' => [
                [
                    'class' => app\components\graylog\GraylogTarget::class,
                    'levels' => ['error', 'warning', 'info'],
                    'source' => getenv('GRAYLOG_SOURCE'),
                    'shouldLogContext' => false,
                    'queue' => 'logQueue',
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
                        'action'
                    ],
                ],
                [
                    'class' => app\components\graylog\GraylogTarget::class,
                    'levels' => ['info'],
                    'categories' => ['api', 'action'],
                    'source' => getenv('GRAYLOG_SOURCE'),
                    'queue' => 'logQueue',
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
                    'class' => yii\log\DbTarget::class,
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
        'db' => $db,
    ], require(__DIR__ . '/components.php')),
    'params' => $params,
    'controllerMap' => [
        'migrate' => [
            'class' => MigrateController::class,
            'migrationPath' => array_merge([
                '@yii/rbac/migrations',
                '@yii/caching/migrations',
                '@yii/log/migrations',
                '@app/migrations',
            ], $migrations),
            'migrationNamespaces' => [
                'yii\queue\db\migrations',
            ],
        ],
        'log' => [
            'class' => LogController::class,
        ]
    ],

];

if (YII_ENV_DEV && false) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => Module::class,
    ];
    // configuration adjustments for 'dev' environment
    // requires version `2.1.21` of yii2-debug module
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
