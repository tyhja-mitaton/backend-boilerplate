<?php
$env = getenv('YII_ENV') ?: 'prod';
$allowedEnvs = ['dev', 'prod', 'test'];
if (!in_array($env, $allowedEnvs, true)) {
    $env = 'prod';
}

defined('YII_DEBUG') or define('YII_DEBUG', filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN));
defined('YII_ENV') or define('YII_ENV', $env);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
date_default_timezone_set('Europe/Moscow');
ini_set('date.timezone', 'Europe/Moscow');
//$dotenv = \Dotenv\Dotenv::createUnsafeImmutable(__DIR__ . '/../');
//$dotenv->load();

$config = require __DIR__ . '/../config/web.php';

function vd($var, $exit = true){
    \yii\helpers\VarDumper::dump($var, 10, true);
    if($exit){exit;}
}

(new yii\web\Application($config))->run();
