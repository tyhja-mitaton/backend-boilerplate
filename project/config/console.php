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
                    'class' => DbTarget::class,
                    'levels' => ['error', 'warning'],
                    'logTable' => '{{%system_log}}'
                ],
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
